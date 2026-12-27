<?php

namespace App\Application\Inbox;

use App\Models\ConversationReply;
use App\Models\MetaInboxEvent;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class ReplyReceipts
{
    public function apply(MetaInboxEvent $event, ConversationReply $reply): bool
    {
        return app(TenantContext::class)->run($reply->tenant_id, function () use ($event, $reply): bool {
            return DB::transaction(function () use ($event, $reply): bool {
                $reply = ConversationReply::whereKey($reply->id)->lockForUpdate()->firstOrFail();
                $event = MetaInboxEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                if ($event->state === 'processed') {
                    return false;
                }$d = $event->event;
                DB::table('reply_receipts')->insert(['tenant_id' => $reply->tenant_id, 'conversation_reply_id' => $reply->id, 'meta_inbox_event_id' => $event->id, 'status' => $d['status'], 'provider_timestamp' => $d['timestamp'], 'created_at' => now()]);
                $rank = ['sent' => 1, 'failed' => 2, 'delivered' => 3, 'read' => 4];
                $later = DB::table('reply_receipts')->where('conversation_reply_id', $reply->id)->whereIn('status', ['sent', 'delivered', 'read'])->where('provider_timestamp', '>', $d['timestamp'])->exists();
                if ($rank[$d['status']] > ($rank[$reply->delivery_state] ?? 0) && ! ($d['status'] === 'failed' && $later)) {
                    $reply->update(['delivery_state' => $d['status']]);
                }
                $event->update(['state' => 'processed', 'tenant_id' => $reply->tenant_id, 'reason' => null]);

                return true;
            });
        });
    }
}
