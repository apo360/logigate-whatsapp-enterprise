<?php

namespace App\Application\Erp;

use App\Application\Messaging\Connections;
use App\Models\ChannelAccount;
use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Models\MessageOutbox;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class AcceptNotification
{
    /** @param array<string,mixed> $input */
    public function handle(ErpIntegration $integration, ErpCredential $credential, string $key, array $input): OutboundMessage
    {
        SimulationOnly::ensure();
        abort_unless($credential->erp_integration_id === $integration->id && $credential->tenant_id === $integration->tenant_id, 403, 'credential_binding_mismatch');
        abort_unless(in_array('notifications.submit', $credential->scopes, true), 403, 'scope_denied');
        abort_if(array_diff(array_keys($input), ['notification_id', 'attempt', 'epoch', 'purpose', 'material_reference', 'expires_at']) !== [], 422, 'unknown_fields');
        abort_unless(preg_match('/^[A-Za-z0-9_\-]{8,128}$/D', $key), 422, 'invalid_idempotency_key');
        $d = Validator::make($input, ['notification_id' => ['required', 'uuid'], 'attempt' => ['required', 'integer', 'min:1'], 'epoch' => ['required', 'integer', 'min:1'], 'purpose' => ['required', 'in:authentication,utility'], 'material_reference' => ['required', 'uuid'], 'expires_at' => ['required', 'date', 'regex:/T.*(?:Z|[+\-][0-9]{2}:[0-9]{2})$/D']])->validate();
        $expires = Carbon::parse($d['expires_at'])->utc();
        $d = ['notification_id' => strtolower($d['notification_id']), 'attempt' => (int) $d['attempt'], 'epoch' => (int) $d['epoch'], 'purpose' => $d['purpose'], 'material_reference' => strtolower($d['material_reference']), 'expires_at' => $expires->toIso8601String()];
        $hash = hash('sha256', $key);
        $fingerprint = hash('sha256', json_encode($d, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($integration, $credential, $d, $expires, $hash, $fingerprint): OutboundMessage {
            $integration = ErpIntegration::whereKey($integration->id)->lockForUpdate()->firstOrFail();
            $existing = ErpSubmission::where('erp_integration_id', $integration->id)->where(fn ($q) => $q->where('idempotency_hash', $hash)->orWhere(fn ($q) => $q->where('notification_id', $d['notification_id'])->where('attempt', $d['attempt'])))->first();
            if ($existing) {
                abort_unless(hash_equals($existing->idempotency_hash, $hash) && hash_equals($existing->fingerprint, $fingerprint), 409, 'idempotency_conflict');

                return OutboundMessage::findOrFail($existing->outbound_message_id);
            }
            abort_unless($integration->accepting && $integration->epoch === $d['epoch'], 409, 'transport_epoch_closed');
            abort_unless($expires->isFuture() && $expires->lte(now()->addMinutes(90)), 422, 'expired_material_reference');
            $actor = User::findOrFail($integration->actor_id);
            abort_unless(app(TenantContext::class)->permits($actor, 'messages.submit'), 403, 'actor_denied');
            $templateId = $d['purpose'] === 'authentication' ? $integration->authentication_template_id : $integration->utility_template_id;
            abort_unless($templateId !== null, 422, 'purpose_not_granted');
            $template = MessageTemplate::findOrFail($templateId);
            $channel = ChannelAccount::findOrFail($integration->channel_account_id);
            abort_unless($template->business_account_id === $channel->business_account_id, 422, 'template_account_mismatch');
            $version = TemplateVersion::where('message_template_id', $template->id)->where('revision', $template->revision)->firstOrFail();
            abort_unless($version->status === 'APPROVED' && $version->category === ($d['purpose'] === 'authentication' ? 'AUTHENTICATION' : 'UTILITY'), 422, 'template_not_sendable');
            $connection = app(Connections::class)->current($channel);
            $message = OutboundMessage::create(['submitted_by' => $actor->id, 'channel_account_id' => $channel->id, 'message_template_id' => $template->id, 'idempotency_hash' => hash('sha256', 'erp:'.$integration->id.':'.$hash), 'fingerprint' => $fingerprint, 'recipient' => '', 'parameters' => [], 'state' => 'queued', 'attempt_number' => 1]);
            $attempt = MessageAttempt::create(['outbound_message_id' => $message->id, 'channel_connection_id' => $connection->id, 'template_version_id' => $version->id, 'number' => 1, 'state' => 'queued']);
            ErpSubmission::create(['erp_integration_id' => $integration->id, 'erp_credential_id' => $credential->id, 'outbound_message_id' => $message->id, ...$d, 'idempotency_hash' => $hash, 'fingerprint' => $fingerprint]);
            MessageOutbox::create(['message_attempt_id' => $attempt->id, 'state' => 'pending']);
            app(StatusEvents::class)->record($message->refresh());

            return $message;
        });
    }
}
