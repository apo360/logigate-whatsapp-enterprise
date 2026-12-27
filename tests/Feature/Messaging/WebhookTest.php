<?php

namespace Tests\Feature\Messaging;

use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\ProcessInbox;
use App\Models\ChannelCredential;
use App\Models\MessageAttempt;
use App\Models\MessageReceipt;
use App\Models\MetaInboxEvent;
use App\Models\OutboundMessage;
use App\Models\ProviderApplication;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Tests\Support\MessagingTestCase;

class WebhookTest extends MessagingTestCase
{
    private function accepted(): OutboundMessage
    {
        $message = $this->submit();
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);

        return $message;
    }

    public function test_signature_is_verified_over_raw_body_before_parsing(): void
    {
        $this->webhook($this->receipt(), 'sha256='.str_repeat('0', 64))->assertForbidden();
        $this->assertSame(0, MetaInboxEvent::count());
        $raw = '{invalid';
        $this->call('POST', '/webhooks/meta/'.$this->providerApp->public_id, [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, $this->providerApp->app_secret)], $raw)->assertStatus(422);
    }

    public function test_verification_challenge_is_per_application(): void
    {
        $url = '/webhooks/meta/'.$this->providerApp->public_id;
        $this->get($url.'?hub.mode=subscribe&hub.verify_token=fictional-verify-token&hub.challenge=123456')->assertOk()->assertContent('123456');
        $this->get($url.'?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=123456')->assertForbidden();
    }

    public function test_durable_ack_then_duplicate_inbox_processing_is_idempotent(): void
    {
        $m = $this->accepted();
        $body = $this->receipt();
        $this->webhook($body)->assertOk();
        $this->webhook($body)->assertOk();
        $this->assertSame(1, MetaInboxEvent::count());
        $this->assertNull($m->refresh()->delivery_state);
        $this->assertSame(1, app(ProcessInbox::class)->pending());
        $this->assertSame(0, app(ProcessInbox::class)->pending());
        $this->assertSame(1, MessageReceipt::count());
        $this->assertSame('delivered', $m->refresh()->delivery_state);
    }

    public function test_read_does_not_regress_on_late_sent_delivered_or_failed(): void
    {
        $m = $this->accepted();
        foreach (['read', 'sent', 'failed', 'delivered'] as $i => $status) {
            $this->webhook($this->receipt($status, timestamp: time() + $i))->assertOk();
            app(ProcessInbox::class)->pending();
        }
        $this->assertSame('read', $m->refresh()->delivery_state);
        $this->assertSame(4, MessageReceipt::count());
    }

    public function test_older_failure_does_not_override_later_sent(): void
    {
        $m = $this->accepted();
        $this->webhook($this->receipt('sent', timestamp: time()))->assertOk();
        app(ProcessInbox::class)->pending();
        $this->webhook($this->receipt('failed', timestamp: time() - 100))->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertSame('sent', $m->refresh()->delivery_state);
    }

    public function test_receipt_before_provider_response_is_reconciled_after_acceptance(): void
    {
        $m = $this->submit();
        $this->webhook($this->receipt())->assertOk();
        $this->assertSame(0, app(ProcessInbox::class)->pending());
        $this->assertSame('waiting', MetaInboxEvent::first()->state);
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);
        $this->assertSame('delivered', $m->refresh()->delivery_state);
        $this->assertSame('processed', MetaInboxEvent::first()->state);
    }

    public function test_historical_connection_receives_after_channel_disable_and_credential_revocation(): void
    {
        $m = $this->accepted();
        $this->sender->update(['state' => 'disabled']);
        ChannelCredential::whereKey($this->connection->channel_credential_id)->update(['revoked_at' => now()]);
        $this->webhook($this->receipt('read'))->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertSame('read', $m->refresh()->delivery_state);
    }

    public function test_unknown_phone_and_wrong_application_never_guess_tenant(): void
    {
        $m = $this->accepted();
        $body = $this->receipt();
        $body['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = '999999';
        $this->webhook($body)->assertOk();
        $other = ProviderApplication::create(['name' => 'Other app', 'external_id' => '909090', 'app_secret' => 'fictional-other-secret', 'verify_token' => 'other-verify']);
        $this->webhook($this->receipt(), application: $other)->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertNull($m->refresh()->delivery_state);
        $this->assertSame(2, MetaInboxEvent::whereNull('tenant_id')->where('state', 'waiting')->count());
    }

    public function test_message_id_matching_is_case_sensitive(): void
    {
        $m = $this->accepted();
        $this->webhook($this->receipt(wamid: 'wamid.fictional001'))->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertNull($m->refresh()->delivery_state);
        $this->assertSame('waiting', MetaInboxEvent::first()->state);
    }

    public function test_inbox_does_not_keep_contact_body_recipient_or_provider_error_description(): void
    {
        $this->accepted();
        $body = $this->receipt('failed', replace: ['recipient_id' => '15550000002', 'errors' => [['code' => 131026, 'title' => 'PRIVATE ERROR', 'error_data' => ['details' => 'PRIVATE DETAIL']]]]);
        $body['entry'][0]['changes'][0]['value']['messages'] = [['text' => ['body' => 'PRIVATE INBOUND TEXT']]];
        $this->webhook($body)->assertOk();
        app(ProcessInbox::class)->pending();
        $raw = DB::table('meta_inbox_events')->value('event');
        foreach (['15550000002', 'PRIVATE ERROR', 'PRIVATE DETAIL', 'PRIVATE INBOUND TEXT'] as $secret) {
            $this->assertStringNotContainsString($secret, $raw);
        }
        $this->assertSame('131026', MessageReceipt::first()->error_code);
    }

    public function test_malformed_batch_has_no_partial_acknowledgement(): void
    {
        $body = $this->receipt();
        $body['entry'][0]['changes'][0]['value']['statuses'][] = ['id' => 'broken'];
        $this->webhook($body)->assertStatus(422);
        $this->assertSame(0, MetaInboxEvent::count());
    }

    public function test_database_failure_returns_retryable_response(): void
    {
        DB::statement('DROP TABLE meta_inbox_events');
        $this->webhook($this->receipt())->assertStatus(503)->assertHeader('Retry-After', '10');
    }

    public function test_tenant_context_is_restored_after_receipt_processing(): void
    {
        $this->accepted();
        $this->webhook($this->receipt())->assertOk();
        app(TenantContext::class)->set(null);
        app(ProcessInbox::class)->pending();
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_waiting_receipt_is_deferred_without_starving_ready_receipts(): void
    {
        $this->webhook($this->receipt(wamid: 'wamid.Unknown'))->assertOk();
        app(ProcessInbox::class)->pending(1);
        $this->travel(31)->seconds();
        $this->accepted();
        $this->webhook($this->receipt())->assertOk();
        $this->assertSame(1, app(ProcessInbox::class)->pending(1));
        $this->assertSame(1, MetaInboxEvent::where('state', 'waiting')->count());
    }

    public function test_ambiguous_provider_ids_are_quarantined_without_tenant_guessing(): void
    {
        $m = $this->accepted();
        $other = $this->submit(['idempotency_key' => 'fictional-other-message']);
        MessageAttempt::where('outbound_message_id', $other->id)->update(['state' => 'accepted', 'provider_id' => 'wamid.Fictional001', 'provider_id_hash' => hash('sha256', 'wamid.Fictional001')]);
        $this->webhook($this->receipt())->assertOk();
        app(ProcessInbox::class)->pending();
        $this->assertSame('quarantined', MetaInboxEvent::first()->state);
        $this->assertNull($m->refresh()->delivery_state);
    }
}
