<?php

namespace App\Application\Inbox;

use App\Application\Automation\RunFlows;
use App\Application\Messaging\ProcessInbox;
use App\Domain\Messaging\MessagingProvider;
use App\Domain\Messaging\ProviderResult;
use App\Jobs\SendConversationReply;
use App\Models\AutomationStep;
use App\Models\ChannelAccount;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationReply;
use App\Models\ReplyOutbox;
use App\Models\User;
use App\Models\WorkspaceChange;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class DispatchReply
{
    public function __construct(private MessagingProvider $provider) {}

    public function publish(int $limit = 100): int
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0 && config('queue.connections.database.driver') === 'database', 503);
        $count = 0;
        $rows = ReplyOutbox::withoutGlobalScopes()->where(fn ($q) => $q->where('state', 'pending')->orWhere(fn ($q) => $q->where('state', 'publishing')->where('lease_until', '<', now())))->orderBy('id')->limit(min(100, max(1, $limit)))->get(['id', 'tenant_id']);
        foreach ($rows as $row) {
            app(TenantContext::class)->run($row->tenant_id, function () use ($row, &$count): void {
                $lease = (string) Str::uuid();
                $e = DB::transaction(function () use ($row, $lease): ?ReplyOutbox {
                    $e = ReplyOutbox::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if ($e->state === 'published' || ($e->state === 'publishing' && $e->lease_until?->isFuture())) {
                        return null;
                    }$e->update(['state' => 'publishing', 'lease_token' => $lease, 'lease_until' => now()->addMinute()]);

                    return $e;
                });
                if (! $e) {
                    return;
                }
                Queue::connection('database')->pushOn('wae-conversations', new SendConversationReply($row->tenant_id, $e->conversation_reply_id));
                $count += ReplyOutbox::whereKey($e->id)->where('lease_token', $lease)->update(['state' => 'published', 'lease_until' => null]);
            });
        }

        return $count;
    }

    public function handle(int $tenant, int $id): void
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503);
        app(TenantContext::class)->run($tenant, function () use ($id): void {
            $claim = DB::transaction(function () use ($id): ?array {
                $candidate = ConversationReply::find($id);
                if (! $candidate) {
                    return null;
                }$c = Conversation::whereKey($candidate->conversation_id)->lockForUpdate()->firstOrFail();
                $reply = ConversationReply::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($reply->state !== 'queued') {
                    return null;
                }
                $actor = User::find($reply->actor_id);
                $connection = ChannelConnection::findOrFail($reply->channel_connection_id);
                $credential = ChannelCredential::findOrFail($connection->channel_credential_id);
                try {
                    abort_unless($actor !== null, 403);
                    app(Replies::class)->assertSendable($actor, $c);
                    $step = AutomationStep::where('conversation_reply_id', $reply->id)->first();
                    abort_if($step && ! app(RunFlows::class)->replyAllowed($step), 422);
                    abort_if(ChannelAccount::findOrFail($c->channel_account_id)->state === 'disabled' || $credential->revoked_at || ($credential->expires_at && ! $credential->expires_at->isFuture()), 422);
                } catch (HttpException|ModelNotFoundException) {
                    $reply->update(['state' => 'rejected', 'error_code' => 'reply_preflight_rejected']);

                    return null;
                }
                $reply->update(['state' => 'submitting', 'started_at' => now()]);

                return [$reply, $c, $connection, $credential];
            });
            if (! $claim) {
                return;
            }[$reply,$c,$connection,$credential] = $claim;
            try {
                $result = $this->provider->sendText($connection->phone_id, $connection->graph_version, $credential->access_token, Contact::findOrFail($c->contact_id)->phone, $reply->body);
            } catch (\Throwable) {
                $result = new ProviderResult('unknown', errorCode: 'transport_uncertain');
            }
            DB::transaction(function () use ($reply, $c, $result): void {
                $c = Conversation::whereKey($c->id)->lockForUpdate()->firstOrFail();
                $r = ConversationReply::whereKey($reply->id)->lockForUpdate()->firstOrFail();
                if (! in_array($r->state, ['submitting', 'unknown'], true)) {
                    return;
                }$r->update(['state' => $result->state, 'provider_id' => $result->providerId, 'provider_id_hash' => $result->providerId ? hash('sha256', $result->providerId) : null, 'error_code' => $result->errorCode]);
                if ($result->state === 'accepted') {
                    ConversationMessage::create(['conversation_id' => $c->id, 'actor_id' => $r->actor_id, 'direction' => 'outbound', 'kind' => 'text', 'body' => $r->body, 'provider_id' => $result->providerId, 'occurred_at' => now()]);
                    $c->update(['first_response_at' => $c->first_response_at ?? now(), 'response_seconds' => $c->waiting_since ? (int) abs(now()->diffInSeconds($c->waiting_since)) : 0, 'waiting_since' => null, 'version' => $c->version + 1]);
                }WorkspaceChange::create(['conversation_id' => $c->id, 'channel_account_id' => $c->channel_account_id, 'kind' => 'reply.updated']);
            });
            if ($result->state === 'accepted') {
                app(ProcessInbox::class)->reconcileReply($reply->refresh());
            }
        });
    }

    public function recover(): int
    {
        SimulationOnly::ensure();
        $count = 0;
        foreach (ConversationReply::withoutGlobalScopes()->where('state', 'submitting')->where('started_at', '<', now()->subMinutes(2))->get(['id', 'tenant_id']) as $r) {
            $count += app(TenantContext::class)->run($r->tenant_id, fn () => ConversationReply::whereKey($r->id)->where('state', 'submitting')->update(['state' => 'unknown', 'error_code' => 'worker_interrupted']));
        }

        return $count;
    }
}
