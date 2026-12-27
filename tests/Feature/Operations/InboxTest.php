<?php

namespace Tests\Feature\Operations;

use App\Application\Inbox\ChannelAccess;
use App\Application\Inbox\DispatchReply;
use App\Application\Inbox\InboundMessages;
use App\Application\Inbox\Replies;
use App\Application\Messaging\ProcessInbox;
use App\Models\ChannelGrant;
use App\Models\Contact;
use App\Models\ContactConsent;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ConversationReply;
use App\Models\InboundDelivery;
use App\Models\ReplyOutbox;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\OperationsTestCase;

class InboxTest extends OperationsTestCase
{
    public function test_ack_is_durable_encrypted_and_processing_is_idempotent(): void
    {
        $b = $this->incoming('CONTEUDO PRIVADO');
        $this->webhook($b)->assertOk();
        $this->webhook($b)->assertOk();
        $this->assertSame(1, InboundDelivery::count());
        $this->assertSame(0, Conversation::count());
        $this->assertStringNotContainsString('CONTEUDO PRIVADO', DB::table('inbound_deliveries')->value('payload'));
        $this->assertSame(1, app(InboundMessages::class)->pending());
        $this->assertSame(0, app(InboundMessages::class)->pending());
        $this->assertSame(1, ConversationMessage::count());
        $this->assertNull(InboundDelivery::first()->payload);
        $this->assertStringNotContainsString('CONTEUDO PRIVADO', DB::table('conversation_messages')->value('body'));
    }

    public function test_same_wamid_changed_content_is_a_conflict(): void
    {
        $this->webhook($this->incoming('A'))->assertOk();
        $this->webhook($this->incoming('B'))->assertConflict();
        $this->assertSame(1, InboundDelivery::count());
    }

    public function test_unknown_channel_waits_without_creating_contacts_or_guessing_tenant(): void
    {
        $b = $this->incoming();
        $b['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = '999999';
        $this->webhook($b)->assertOk();
        app(InboundMessages::class)->pending();
        $this->assertSame('waiting', InboundDelivery::first()->state);
        $this->assertSame(0, Contact::count());
        $this->assertNull(InboundDelivery::first()->tenant_id);
    }

    public function test_case_sensitive_ids_and_old_events_do_not_extend_service_window(): void
    {
        $old = now()->subDays(2)->timestamp;
        $c = $this->receive(timestamp: $old);
        $this->receive('Outra', 'wamid.inbound001', $old - 50);
        $this->assertSame(2, ConversationMessage::count());
        $this->assertSame($old, $c->refresh()->last_inbound_at->timestamp);
        $this->expectException(HttpException::class);
        app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-window-key');
    }

    public function test_unsupported_message_has_no_unvalidated_content(): void
    {
        $c = $this->receive(replace: ['type' => 'unknown', 'secret' => ['password' => 'never-store']]);
        $m = ConversationMessage::first();
        $this->assertSame('unsupported', $m->kind);
        $this->assertNull($m->body);
        $this->assertSame(1, Conversation::count());
    }

    public function test_private_channel_requires_explicit_grant_and_revocation_takes_effect(): void
    {
        $c = $this->receive();
        $u = $this->member();
        $this->assertFalse(app(ChannelAccess::class)->allows($u, $this->sender->id));
        $g = ChannelGrant::create(['user_id' => $u->id, 'channel_account_id' => $this->sender->id]);
        $this->assertSame($c->id, app(ChannelAccess::class)->conversation($u, $c->public_id)->id);
        $g->delete();
        $this->expectException(ModelNotFoundException::class);
        app(ChannelAccess::class)->conversation($u, $c->public_id);
    }

    public function test_other_tenant_cannot_query_or_corrupt_conversation(): void
    {
        $c = $this->receive();
        [$other,$actor] = $this->organization('Other');
        app(TenantContext::class)->set($other->id);
        $this->assertSame(0, Conversation::count());
        $this->expectException(ModelNotFoundException::class);
        app(ChannelAccess::class)->conversation($actor, $c->public_id);
    }

    public function test_note_is_internal_and_never_creates_outbox(): void
    {
        $c = $this->receive();
        app(Replies::class)->note($this->actor, $c->public_id, 'NOTA PRIVADA');
        $this->assertSame(1, ConversationMessage::where('direction', 'internal')->count());
        $this->assertSame(0, ReplyOutbox::count());
        Http::assertNothingSent();
        $this->assertStringNotContainsString('NOTA PRIVADA', DB::table('conversation_messages')->where('direction', 'internal')->value('body'));
    }

    public function test_reply_queue_idempotency_and_rollback_have_no_http_side_effect(): void
    {
        $c = $this->receive();
        $a = app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-key-00001');
        $b = app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-key-00001');
        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, ReplyOutbox::count());
        DB::beginTransaction();
        app(Replies::class)->queue($this->actor, $c->public_id, 'Outra', 'reply-key-00002');
        DB::rollBack();
        $this->assertSame(1, ConversationReply::count());
        Http::assertNothingSent();
    }

    public function test_changed_reply_with_same_key_is_rejected(): void
    {
        $c = $this->receive();
        app(Replies::class)->queue($this->actor, $c->public_id, 'A', 'reply-key-00001');
        $this->expectException(HttpException::class);
        app(Replies::class)->queue($this->actor, $c->public_id, 'B', 'reply-key-00001');
    }

    public function test_durable_reply_jobs_only_contain_ids_and_duplicate_jobs_post_once(): void
    {
        $c = $this->receive();
        $r = app(Replies::class)->queue($this->actor, $c->public_id, 'RESPOSTA PRIVADA', 'reply-key-00001');
        $d = app(DispatchReply::class);
        $this->assertSame(1, $d->publish());
        $this->assertStringNotContainsString('RESPOSTA PRIVADA', DB::table('jobs')->value('payload'));
        $job = Queue::connection('database')->pop('wae-conversations');
        $job->fire();
        $job->delete();
        $d->handle($this->tenant->id, $r->id);
        Http::assertSentCount(1);
        $this->assertSame('accepted', $r->refresh()->state);
        $this->assertNull($r->delivery_state);
        $this->assertSame(1, ConversationMessage::where('direction', 'outbound')->count());
    }

    public function test_timeout_does_not_retry_or_retrieve_again(): void
    {
        $c = $this->receive();
        $r = app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-key-00001');
        $this->fakeHttp(['*' => Http::response([], 503)]);
        app(DispatchReply::class)->handle($this->tenant->id, $r->id);
        app(DispatchReply::class)->handle($this->tenant->id, $r->id);
        $this->assertSame('unknown', $r->refresh()->state);
        Http::assertSentCount(1);
    }

    public function test_window_and_channel_revocation_are_rechecked_before_send(): void
    {
        $c = $this->receive();
        $u = $this->member();
        $grant = ChannelGrant::create(['channel_account_id' => $c->channel_account_id, 'user_id' => $u->id]);
        $r = app(Replies::class)->queue($u, $c->public_id, 'Resposta', 'reply-key-00001');
        $grant->delete();
        app(DispatchReply::class)->handle($this->tenant->id, $r->id);
        $this->assertSame('rejected', $r->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_interrupted_reply_is_marked_unknown_and_never_requeued(): void
    {
        $c = $this->receive();
        $r = app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-key-00001');
        $r->update(['state' => 'submitting', 'started_at' => now()->subMinutes(3)]);
        $this->assertSame(1, app(DispatchReply::class)->recover());
        app(DispatchReply::class)->handle($this->tenant->id, $r->id);
        $this->assertSame('unknown', $r->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_reply_receipts_correlate_early_and_never_regress_read(): void
    {
        $c = $this->receive();
        $r = app(Replies::class)->queue($this->actor, $c->public_id, 'Resposta', 'reply-key-00001');
        $this->webhook($this->receipt('read'))->assertOk();
        app(ProcessInbox::class)->pending();
        app(DispatchReply::class)->handle($this->tenant->id, $r->id);
        $this->assertSame('read', $r->refresh()->delivery_state);
        $this->webhook($this->receipt('sent', timestamp: time() + 1))->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertSame('read', $r->refresh()->delivery_state);
    }

    public function test_stop_suppresses_contact_and_revokes_marketing_without_outbound(): void
    {
        $c = $this->receive('STOP');
        $contact = Contact::findOrFail($c->contact_id);
        $this->assertTrue($contact->suppressed);
        $this->assertSame('revoked', ContactConsent::first()->state);
        $this->assertSame(0, ConversationReply::count());
        Http::assertNothingSent();
    }
}
