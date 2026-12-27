<?php

namespace App\Application\Inbox;

use App\Application\Messaging\Connections;
use App\Models\ChannelAccount;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationReply;
use App\Models\ReplyOutbox;
use App\Models\User;
use App\Models\WorkspaceChange;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class Replies
{
    public function queue(User $actor, string $conversation, string $body, string $key): ConversationReply
    {
        SimulationOnly::ensure();
        abort_unless(app(TenantContext::class)->permits($actor, 'messages.submit'), 403);
        abort_unless(strlen($body) > 0 && mb_strlen($body) <= 4096 && preg_match('/^[A-Za-z0-9_\-]{8,128}$/D', $key), 422, 'invalid_reply');
        $c = app(ChannelAccess::class)->conversation($actor, $conversation);
        $hash = hash('sha256', $key);
        $fingerprint = hash_hmac('sha256', $conversation.'|'.$body, (string) config('app.key'));

        return DB::transaction(function () use ($c, $actor, $body, $hash, $fingerprint): ConversationReply {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $existing = ConversationReply::where('actor_id', $actor->id)->where('idempotency_hash', $hash)->first();
            if ($existing) {
                abort_unless(hash_equals($existing->fingerprint, $fingerprint), 409, 'reply_conflict');

                return $existing;
            }
            $c = Conversation::whereKey($c->id)->lockForUpdate()->firstOrFail();
            $this->assertSendable($actor, $c);
            $connection = app(Connections::class)->current(ChannelAccount::findOrFail($c->channel_account_id));
            $reply = ConversationReply::create(['conversation_id' => $c->id, 'actor_id' => $actor->id, 'channel_connection_id' => $connection->id, 'idempotency_hash' => $hash, 'fingerprint' => $fingerprint, 'body' => $body, 'state' => 'queued']);
            ReplyOutbox::create(['conversation_reply_id' => $reply->id, 'state' => 'pending']);

            return $reply;
        });
    }

    public function assertSendable(User $actor, Conversation $c): void
    {
        app(ChannelAccess::class)->conversation($actor, $c->public_id);
        abort_unless(app(TenantContext::class)->permits($actor, 'messages.submit'), 403);
        abort_unless($c->state !== 'closed' && $c->last_inbound_at && $c->last_inbound_at->gt(now()->subHours((int) config('operations.service_window_hours'))), 422, 'service_window_closed');
        abort_if(Contact::findOrFail($c->contact_id)->suppressed, 422, 'contact_suppressed');
        $assigned = $c->getAttribute('assigned_user_id');
        abort_unless($assigned === null || $assigned === $actor->id || app(TenantContext::class)->permits($actor, 'channels.manage'), 403, 'assigned_to_another_operator');
    }

    public function note(User $actor, string $id, string $text): ConversationMessage
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'conversations.reply'), 403);
        abort_unless(strlen($text) > 0 && mb_strlen($text) <= 4096, 422);
        $c = app(ChannelAccess::class)->conversation($actor, $id);

        return DB::transaction(function () use ($actor, $c, $text): ConversationMessage {
            $m = ConversationMessage::create(['conversation_id' => $c->id, 'actor_id' => $actor->id, 'direction' => 'internal', 'kind' => 'note', 'body' => $text, 'occurred_at' => now()]);
            WorkspaceChange::create(['conversation_id' => $c->id, 'channel_account_id' => $c->channel_account_id, 'kind' => 'note.created']);

            return $m;
        });
    }
}
