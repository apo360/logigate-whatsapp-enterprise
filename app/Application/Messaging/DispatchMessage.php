<?php

namespace App\Application\Messaging;

use App\Application\Automation\RunFlows;
use App\Application\Campaigns\Campaigns;
use App\Application\Erp\DeliverNotification;
use App\Application\Inbox\ChannelAccess;
use App\Domain\Messaging\MessagingProvider;
use App\Domain\Messaging\ProviderResult;
use App\Models\AutomationStep;
use App\Models\CampaignRecipient;
use App\Models\ChannelAccount;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\TemplateVersion;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class DispatchMessage
{
    public function __construct(private MessagingProvider $provider) {}

    public function handle(int $tenantId, int $attemptId): void
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503, 'worker_requires_committed_intent');
        app(TenantContext::class)->run($tenantId, function () use ($attemptId): void {
            $claimed = DB::transaction(function () use ($attemptId): ?array {
                $candidate = MessageAttempt::find($attemptId);
                if (! $candidate) {
                    return null;
                }
                $message = OutboundMessage::whereKey($candidate->outbound_message_id)->lockForUpdate()->firstOrFail();
                $attempt = MessageAttempt::whereKey($attemptId)->lockForUpdate()->firstOrFail();
                if ($attempt->state !== 'queued' || $message->attempt_number !== $attempt->number) {
                    return null;
                }
                $connection = ChannelConnection::findOrFail($attempt->channel_connection_id);
                $channel = ChannelAccount::whereKey($connection->channel_account_id)->lockForUpdate()->firstOrFail();
                $credential = ChannelCredential::findOrFail($connection->channel_credential_id);
                $version = TemplateVersion::findOrFail($attempt->template_version_id);
                $template = MessageTemplate::whereKey($version->message_template_id)->lockForUpdate()->firstOrFail();
                $actor = User::find($message->submitted_by);
                $valid = $actor !== null && app(ChannelAccess::class)->allows($actor, $channel->id) && app(TenantContext::class)->permits($actor, 'messages.submit') && Tenant::whereKey($message->tenant_id)->where('is_active', true)->exists() && $channel->state !== 'disabled' && ! $credential->revoked_at && (! $credential->expires_at || $credential->expires_at->isFuture()) && $template->revision === $version->revision && $version->status === 'APPROVED';
                $campaignRecipient = CampaignRecipient::where('outbound_message_id', $message->id)->first();
                if ($campaignRecipient && ! app(Campaigns::class)->allowed($campaignRecipient)) {
                    $valid = false;
                }
                $automationStep = AutomationStep::where('outbound_message_id', $message->id)->first();
                if ($automationStep && ! app(RunFlows::class)->allowed($automationStep, $message)) {
                    $valid = false;
                }
                if (! $valid) {
                    $attempt->update(['state' => 'rejected', 'error_code' => 'preflight_rejected', 'completed_at' => now()]);
                    $message->update(['state' => 'rejected']);

                    return null;
                }
                $attempt->update(['state' => 'submitting', 'started_at' => now()]);
                $message->update(['state' => 'submitting']);

                return [$message, $attempt, $connection, $credential, $template];
            });
            if (! $claimed) {
                return;
            }
            [$message,$attempt,$connection,$credential,$template] = $claimed;
            try {
                $submission = ErpSubmission::where('outbound_message_id', $message->id)->first();
                $result = $submission ? app(DeliverNotification::class)->send($submission, $message, $attempt, $connection, $credential, $template) : $this->provider->send($connection->phone_id, $connection->graph_version, $credential->access_token, $message->recipient, $template->name, $template->language, $message->parameters);
            } catch (\Throwable) {
                $result = new ProviderResult('unknown', errorCode: 'transport_uncertain');
            }
            // A decisão submitting já está durável. Falha a seguir ao POST nunca volta a queued.
            DB::transaction(function () use ($message, $attempt, $result): void {
                $message = OutboundMessage::whereKey($message->id)->lockForUpdate()->firstOrFail();
                $attempt = MessageAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                if (! in_array($attempt->state, ['submitting', 'unknown'], true)) {
                    return;
                }
                $attempt->update(['state' => $result->state, 'provider_id' => $result->providerId, 'provider_id_hash' => $result->providerId ? hash('sha256', $result->providerId) : null, 'error_code' => $result->errorCode, 'completed_at' => now()]);
                if ($message->attempt_number === $attempt->number) {
                    $message->update(['state' => $result->state]);
                }
            });
            if ($result->state === 'accepted') {
                app(ProcessInbox::class)->reconcile($attempt->refresh());
            }
        });
    }

    public function recoverStalled(): int
    {
        SimulationOnly::ensure();
        $context = app(TenantContext::class);
        $count = 0;
        foreach (MessageAttempt::withoutGlobalScopes()->where('state', 'submitting')->where('started_at', '<', now()->subMinutes(2))->get(['id', 'tenant_id']) as $row) {
            $context->run($row->tenant_id, function () use ($row, &$count): void {
                DB::transaction(function () use ($row, &$count): void {
                    $candidate = MessageAttempt::findOrFail($row->id);
                    $message = OutboundMessage::whereKey($candidate->outbound_message_id)->lockForUpdate()->firstOrFail();
                    $attempt = MessageAttempt::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if ($attempt->state !== 'submitting' || ! $attempt->started_at?->lt(now()->subMinutes(2))) {
                        return;
                    }
                    $attempt->update(['state' => 'unknown', 'error_code' => 'worker_interrupted', 'completed_at' => now()]);
                    if ($message->attempt_number === $attempt->number) {
                        $message->update(['state' => 'unknown']);
                    } $count++;
                });
            });
        }

        return $count;
    }
}
