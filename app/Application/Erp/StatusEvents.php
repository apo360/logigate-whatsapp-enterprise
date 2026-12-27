<?php

namespace App\Application\Erp;

use App\Models\ErpIntegration;
use App\Models\ErpStatusEvent;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Models\OutboundMessage;
use Illuminate\Support\Str;

final class StatusEvents
{
    /** @return array<string,mixed> */
    public function snapshot(OutboundMessage $message): array
    {
        $s = ErpSubmission::where('outbound_message_id', $message->id)->firstOrFail();
        $i = ErpIntegration::findOrFail($s->erp_integration_id);
        $a = MessageAttempt::where('outbound_message_id', $message->id)->where('number', $message->attempt_number)->firstOrFail();

        return ['schema_version' => 1, 'type' => 'notification.status', 'integration_id' => $i->public_id, 'notification_id' => $s->notification_id, 'attempt' => $s->attempt, 'epoch' => $s->epoch, 'message_id' => $message->public_id, 'provider_attempt' => $a->number, 'channel_version_id' => (string) $a->channel_connection_id, 'status_version' => $message->state_version, 'state' => $message->state, 'delivery_state' => $message->delivery_state, 'provider_message_id' => $a->provider_id, 'failure_code' => $a->error_code];
    }

    public function record(OutboundMessage $message): void
    {
        $s = ErpSubmission::where('outbound_message_id', $message->id)->first();
        if (! $s) {
            return;
        }
        $id = (string) Str::uuid();
        ErpStatusEvent::firstOrCreate(['erp_submission_id' => $s->id, 'state_version' => $message->state_version], ['event_id' => $id, 'payload' => ['event_id' => $id, 'occurred_at' => now()->utc()->toIso8601String(), ...$this->snapshot($message)], 'state' => 'pending', 'deliveries' => 0]);
    }
}
