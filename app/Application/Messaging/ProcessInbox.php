<?php

namespace App\Application\Messaging;

use App\Application\Inbox\ReplyReceipts;
use App\Models\ChannelConnection;
use App\Models\ConversationReply;
use App\Models\MessageAttempt;
use App\Models\MessageReceipt;
use App\Models\MetaInboxEvent;
use App\Models\OutboundMessage;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class ProcessInbox
{
    public function pending(int $limit = 100): int
    {
        SimulationOnly::ensure();
        $count = 0;
        foreach (MetaInboxEvent::whereIn('state', ['received', 'waiting'])->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))->orderBy('next_attempt_at')->orderBy('id')->limit(min(1000, max(1, $limit)))->pluck('id') as $id) {
            $count += (int) $this->process($id);
        }

        return $count;
    }

    public function reconcile(MessageAttempt $attempt): void
    {
        $connection = ChannelConnection::findOrFail($attempt->channel_connection_id);
        foreach (MetaInboxEvent::where('provider_application_id', $connection->provider_application_id)->where('provider_id_hash', $attempt->provider_id_hash)->whereIn('state', ['received', 'waiting'])->pluck('id') as $id) {
            $this->process($id);
        }
    }

    public function reconcileReply(ConversationReply $reply): void
    {
        $c = ChannelConnection::findOrFail($reply->channel_connection_id);
        foreach (MetaInboxEvent::where('provider_application_id', $c->provider_application_id)->where('provider_id_hash', $reply->provider_id_hash)->whereIn('state', ['received', 'waiting'])->pluck('id') as $id) {
            $this->process($id);
        }
    }

    public function process(int $id): bool
    {
        SimulationOnly::ensure();
        $event = MetaInboxEvent::findOrFail($id);
        if (in_array($event->state, ['processed', 'quarantined'], true)) {
            return false;
        }
        $data = $event->event;
        $connections = ChannelConnection::withoutGlobalScopes()->where('provider_application_id', $event->provider_application_id)->where('waba_id', $data['waba'])->where('phone_id', $data['phone'])->pluck('id');
        $attempts = MessageAttempt::withoutGlobalScopes()->whereIn('channel_connection_id', $connections)->where('provider_id_hash', hash('sha256', $data['wamid']))->get()->filter(fn (MessageAttempt $a): bool => $a->provider_id === $data['wamid']);
        $replies = ConversationReply::withoutGlobalScopes()->whereIn('channel_connection_id', $connections)->where('provider_id_hash', hash('sha256', $data['wamid']))->get()->filter(fn ($r) => $r->provider_id === $data['wamid']);
        if ($replies->count() > 0) {
            if ($replies->count() !== 1 || $attempts->count() > 0) {
                $event->update(['state' => 'quarantined', 'reason' => 'ambiguous_provider_id']);

                return false;
            }

            return app(ReplyReceipts::class)->apply($event, $replies->first());
        }
        if ($attempts->count() !== 1) {
            MetaInboxEvent::whereKey($event->id)->whereIn('state', ['received', 'waiting'])->update(['state' => $attempts->count() > 1 ? 'quarantined' : 'waiting', 'reason' => $attempts->count() > 1 ? 'ambiguous_provider_id' : 'attempt_not_known', 'next_attempt_at' => now()->addSeconds(30)]);

            return false;
        }
        $attempt = $attempts->first();

        return app(TenantContext::class)->run($attempt->tenant_id, function () use ($event, $attempt, $data): bool {
            return DB::transaction(function () use ($event, $attempt, $data): bool {
                // Mesmo ordenamento de locks usado pelo worker.
                $message = OutboundMessage::whereKey($attempt->outbound_message_id)->lockForUpdate()->firstOrFail();
                $attempt = MessageAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                $event = MetaInboxEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                if ($event->state === 'processed') {
                    return false;
                }
                MessageReceipt::create(['message_attempt_id' => $attempt->id, 'meta_inbox_event_id' => $event->id, 'status' => $data['status'], 'provider_timestamp' => $data['timestamp'], 'error_code' => $data['error']]);
                $event->update(['tenant_id' => $attempt->tenant_id, 'state' => 'processed', 'reason' => null]);
                // Recibos de uma tentativa anterior ficam no histórico, sem sobrepor a tentativa actual.
                if ($message->attempt_number === $attempt->number) {
                    $rank = ['sent' => 1, 'failed' => 2, 'delivered' => 3, 'read' => 4];
                    $new = $data['status'];
                    $current = $message->delivery_state;
                    $laterPositive = MessageReceipt::where('message_attempt_id', $attempt->id)->whereIn('status', ['sent', 'delivered', 'read'])->where('provider_timestamp', '>', $data['timestamp'])->exists();
                    if (($rank[$new] > ($rank[$current] ?? 0)) && ! ($new === 'failed' && $laterPositive)) {
                        $message->update(['delivery_state' => $new]);
                    }
                }

                return true;
            });
        });
    }
}
