<?php

namespace App\Application\Messaging;

use App\Application\Inbox\ChannelAccess;
use App\Models\AutomationStep;
use App\Models\CampaignRecipient;
use App\Models\ChannelAccount;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Models\MessageOutbox;
use App\Models\MessageTemplate;
use App\Models\OutboundMessage;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class SubmitMessage
{
    public function __construct(private Connections $connections, private Templates $templates) {}

    /** @param array<string,mixed> $input */
    public function submit(User $user, array $input): OutboundMessage
    {
        SimulationOnly::ensure();
        abort_unless(app(TenantContext::class)->permits($user, 'messages.submit'), 403);
        $data = Validator::make($input, [
            'idempotency_key' => ['required', 'string', 'min:8', 'max:128', 'regex:/^[A-Za-z0-9_\-]+$/D'],
            'channel' => ['required', 'ulid'], 'template' => ['required', 'ulid'], 'recipient' => ['required', 'regex:/^[1-9][0-9]{7,14}$/D'],
            'parameters' => ['present', 'array', 'list', 'max:20'], 'parameters.*' => ['required', 'string', 'max:1024'],
        ])->validate();
        $hash = hash('sha256', $data['idempotency_key']);
        $fingerprint = hash_hmac('sha256', json_encode([$data['channel'], $data['template'], $data['recipient'], $data['parameters']], JSON_THROW_ON_ERROR), (string) config('app.key'));

        return DB::transaction(function () use ($user, $data, $hash, $fingerprint): OutboundMessage {
            // Serializa submissões do mesmo actor; o índice único é a última defesa.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing = OutboundMessage::where('submitted_by', $user->id)->where('idempotency_hash', $hash)->first();
            if ($existing) {
                abort_unless(hash_equals($existing->fingerprint, $fingerprint), 409, 'idempotency_conflict');

                return $existing;
            }
            $channel = ChannelAccount::where('public_id', $data['channel'])->firstOrFail();
            app(ChannelAccess::class)->assert($user, $channel->id);
            $template = MessageTemplate::where('public_id', $data['template'])->where('business_account_id', $channel->business_account_id)->lockForUpdate()->firstOrFail();
            $version = $this->templates->sendable($template);
            $this->templates->validateParameters($version, $data['parameters']);
            $connection = $this->connections->current($channel);
            $message = OutboundMessage::create(['submitted_by' => $user->id, 'channel_account_id' => $channel->id, 'message_template_id' => $template->id,
                'idempotency_hash' => $hash, 'fingerprint' => $fingerprint, 'recipient' => $data['recipient'], 'parameters' => $data['parameters'], 'state' => 'queued', 'attempt_number' => 1]);
            $attempt = MessageAttempt::create(['outbound_message_id' => $message->id, 'channel_connection_id' => $connection->id, 'template_version_id' => $version->id, 'number' => 1, 'state' => 'queued']);
            MessageOutbox::create(['message_attempt_id' => $attempt->id, 'state' => 'pending']);

            return $message;
        });
    }

    public function retry(User $user, OutboundMessage $message): OutboundMessage
    {
        SimulationOnly::ensure();
        abort_if(CampaignRecipient::where('outbound_message_id', $message->id)->exists() || AutomationStep::where('outbound_message_id', $message->id)->exists(), 409, 'workflow_owns_retries');
        abort_if(ErpSubmission::where('outbound_message_id', $message->id)->exists(), 409, 'erp_owns_retries');
        abort_unless(app(TenantContext::class)->permits($user, 'messages.submit'), 403);

        return DB::transaction(function () use ($message): OutboundMessage {
            $message = OutboundMessage::whereKey($message->id)->lockForUpdate()->firstOrFail();
            abort_unless($message->state === 'rejected', 409, 'retry_requires_definite_rejection');
            $prior = MessageAttempt::where('outbound_message_id', $message->id)->where('number', $message->attempt_number)->lockForUpdate()->firstOrFail();
            abort_unless($prior->state === 'rejected', 409, 'retry_requires_definite_rejection');
            $template = MessageTemplate::findOrFail($message->message_template_id);
            $version = $this->templates->sendable($template);
            $this->templates->validateParameters($version, $message->parameters);
            $connection = $this->connections->current(ChannelAccount::findOrFail($message->channel_account_id));
            $message->update(['state' => 'queued', 'attempt_number' => $message->attempt_number + 1, 'delivery_state' => null]);
            $attempt = MessageAttempt::create(['outbound_message_id' => $message->id, 'channel_connection_id' => $connection->id, 'template_version_id' => $version->id, 'number' => $message->attempt_number, 'state' => 'queued']);
            MessageOutbox::create(['message_attempt_id' => $attempt->id, 'state' => 'pending']);

            return $message;
        });
    }
}
