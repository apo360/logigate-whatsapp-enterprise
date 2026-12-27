<?php

namespace Tests\Feature\Messaging;

use App\Application\Messaging\DispatchMessage;
use App\Application\Messaging\PublishOutbox;
use App\Application\Messaging\SubmitMessage;
use App\Application\Messaging\Templates;
use App\Jobs\SendMessage;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\Membership;
use App\Models\MessageAttempt;
use App\Models\MessageOutbox;
use App\Models\OutboundMessage;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\MessagingTestCase;

class MessageFlowTest extends MessagingTestCase
{
    public function test_submission_is_atomic_idempotent_and_contains_no_http_side_effect(): void
    {
        $a = $this->submit();
        $b = $this->submit();
        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, OutboundMessage::count());
        $this->assertSame(1, MessageAttempt::count());
        $this->assertSame(1, MessageOutbox::count());
        Http::assertNothingSent();
    }

    public function test_conflicting_key_is_rejected(): void
    {
        $this->submit();
        $this->expectException(HttpException::class);
        $this->submit(['recipient' => '15550000003']);
    }

    public function test_transaction_rollback_discards_message_attempt_and_outbox(): void
    {
        DB::beginTransaction();
        $this->submit();
        DB::rollBack();
        $this->assertSame(0, OutboundMessage::count());
        $this->assertSame(0, MessageAttempt::count());
        $this->assertSame(0, MessageOutbox::count());
    }

    public function test_recipient_and_parameters_are_encrypted_and_hidden(): void
    {
        $m = $this->submit();
        $raw = DB::table('outbound_messages')->first();
        $this->assertStringNotContainsString('15550000002', $raw->recipient);
        $this->assertStringNotContainsString('REF-FICTICIA', $raw->parameters);
        $this->assertStringNotContainsString('REF-FICTICIA', $m->toJson());
        $this->assertStringNotContainsString('15550000002', $m->toJson());
        $job = serialize(new SendMessage($this->tenant->id, MessageAttempt::first()->id));
        $this->assertStringNotContainsString('REF-FICTICIA', $job);
        $this->assertStringNotContainsString('fictional-meta-token', $job);
    }

    public function test_duplicate_jobs_submit_only_once(): void
    {
        $message = $this->submit();
        $attempt = MessageAttempt::first();
        $worker = app(DispatchMessage::class);
        $worker->handle($this->tenant->id, $attempt->id);
        $worker->handle($this->tenant->id, $attempt->id);
        $this->assertSame('accepted', $message->refresh()->state);
        Http::assertSentCount(1);
        $this->assertNull($message->delivery_state);
        $this->assertSame('wamid.Fictional001', $attempt->refresh()->provider_id);
    }

    public function test_timeout_blocks_manual_and_job_retries(): void
    {
        $m = $this->submit();
        $a = MessageAttempt::first();
        $this->fakeHttp(['*' => Http::response([], 503)]);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('unknown', $m->refresh()->state);
        Http::assertSentCount(1);
        $this->expectException(HttpException::class);
        app(SubmitMessage::class)->retry($this->actor, $m);
    }

    public function test_definite_rejection_can_retry_with_new_credential_preserving_old_attempt(): void
    {
        $m = $this->submit();
        $a = MessageAttempt::first();
        $this->fakeHttp(['*' => Http::response(['error' => ['code' => 190]], 401)]);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        ChannelCredential::whereKey($this->connection->channel_credential_id)->update(['revoked_at' => now()]);
        ChannelCredential::create(['channel_account_id' => $this->sender->id, 'version' => 2, 'created_by' => $this->actor->id, 'access_token' => 'fictional-rotated-token']);
        app(SubmitMessage::class)->retry($this->actor, $m->refresh());
        $new = MessageAttempt::latest('id')->first();
        $this->assertNotSame($a->channel_connection_id, $new->channel_connection_id);
        $this->assertSame('rejected', $a->refresh()->state);
        $this->assertSame(2, MessageAttempt::count());
        $this->fakeHttp(['*' => Http::response(['messages' => [['id' => 'wamid.Retry']]])]);
        app(DispatchMessage::class)->handle($this->tenant->id, $new->id);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer fictional-rotated-token'));
    }

    public function test_disabled_channel_revoked_token_and_paused_template_block_before_provider(): void
    {
        foreach (['disabled', 'revoked', 'paused'] as $i => $case) {
            $m = $this->submit(['idempotency_key' => 'fictional-case-'.$i]);
            $a = MessageAttempt::latest('id')->first();
            if ($case === 'disabled') {
                $this->sender->update(['state' => 'disabled']);
            }
            if ($case === 'revoked') {
                ChannelCredential::whereKey($this->connection->channel_credential_id)->update(['revoked_at' => now()]);
            }
            if ($case === 'paused') {
                $this->fakeHttp(['*' => Http::response(['data' => [$this->definition('PAUSED')]])]);
                app(Templates::class)->sync($this->sender);
                $this->fakeHttp();
            }
            app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
            $this->assertSame('rejected', $m->refresh()->state);
            Http::assertNothingSent();
            $this->sender->update(['state' => 'configured']);
            ChannelCredential::whereKey($this->connection->channel_credential_id)->update(['revoked_at' => null]);
        }
    }

    public function test_cross_tenant_attempt_is_ignored_and_context_restored(): void
    {
        $this->submit();
        $a = MessageAttempt::first();
        [$other] = $this->organization('Other');
        app(DispatchMessage::class)->handle($other->id, $a->id);
        Http::assertNothingSent();
        $this->assertSame('queued', $a->refresh()->state);
        $this->assertSame($this->tenant->id, app(TenantContext::class)->id());
    }

    public function test_stalled_submitting_attempt_becomes_unknown_without_requeue(): void
    {
        $m = $this->submit();
        $a = MessageAttempt::first();
        $a->update(['state' => 'submitting', 'started_at' => now()->subMinutes(3)]);
        $m->update(['state' => 'submitting']);
        $this->assertSame(1, app(DispatchMessage::class)->recoverStalled());
        $this->assertSame('unknown', $m->refresh()->state);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        Http::assertNothingSent();
    }

    public function test_outbox_uses_durable_queue_and_jobs_only_contain_ids(): void
    {
        $this->submit();
        $this->assertSame(1, app(PublishOutbox::class)->publish());
        $this->assertSame(0, app(PublishOutbox::class)->publish());
        $job = DB::table('jobs')->first();
        $this->assertSame('wae-messages', $job->queue);
        $this->assertStringNotContainsString('REF-FICTICIA', $job->payload);
        $this->assertStringNotContainsString('fictional-meta-token', $job->payload);
        $queued = Queue::connection('database')->pop('wae-messages');
        $queued->fire();
        $queued->delete();
        $this->assertSame('accepted', OutboundMessage::first()->state);
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_outbox_expired_lease_recovers_and_active_lease_waits(): void
    {
        $this->submit();
        $outbox = MessageOutbox::first();
        $outbox->update(['state' => 'publishing', 'lease_token' => 'fictional', 'lease_until' => now()->addMinute()]);
        $this->assertSame(0, app(PublishOutbox::class)->publish());
        $outbox->update(['lease_until' => now()->subSecond()]);
        $this->assertSame(1, app(PublishOutbox::class)->publish());
    }

    public function test_sync_and_null_queue_are_refused(): void
    {
        $this->submit();
        config(['messaging.queue_connection' => 'sync']);
        $this->expectException(HttpException::class);
        app(PublishOutbox::class)->publish();
    }

    public function test_authentication_template_is_never_persisted_as_an_otp_message(): void
    {
        $this->fakeHttp(['*' => Http::response(['data' => [$this->definition('APPROVED', 'AUTHENTICATION')]])]);
        app(Templates::class)->sync($this->sender);
        try {
            $this->submit();
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(0, OutboundMessage::count());
        $this->assertSame(0, MessageOutbox::count());
    }

    public function test_inactive_tenant_and_expired_credential_are_preflight_rejections(): void
    {
        $m = $this->submit();
        $a = MessageAttempt::first();
        $this->tenant->update(['is_active' => false]);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('rejected', $m->refresh()->state);
        Http::assertNothingSent();
        $this->tenant->update(['is_active' => true]);
        $m = app(SubmitMessage::class)->retry($this->actor, $m);
        $a = MessageAttempt::latest('id')->first();
        ChannelCredential::whereKey($this->connection->channel_credential_id)->update(['expires_at' => now()->subSecond()]);
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('rejected', $m->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_http_is_outside_transaction_and_after_durable_claim(): void
    {
        $this->submit();
        $this->fakeHttp(['*' => function () {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertSame('submitting', MessageAttempt::first()->state);

            return Http::response(['messages' => [['id' => 'wamid.Committed']]]);
        }]);
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);
        $this->assertSame('accepted', OutboundMessage::first()->state);
    }

    public function test_outbox_crash_after_enqueue_allows_duplicate_jobs_without_duplicate_post(): void
    {
        $this->submit();
        app(PublishOutbox::class)->publish();
        MessageOutbox::first()->update(['state' => 'publishing', 'lease_until' => now()->subSecond()]);
        app(PublishOutbox::class)->publish();
        $this->assertSame(2, DB::table('jobs')->count());
        while ($job = Queue::connection('database')->pop('wae-messages')) {
            $job->fire();
            $job->delete();
        }
        Http::assertSentCount(1);
        $this->assertSame('accepted', OutboundMessage::first()->state);
    }

    public function test_publisher_refuses_uncommitted_outer_transaction(): void
    {
        DB::beginTransaction();
        $this->submit();
        try {
            app(PublishOutbox::class)->publish();
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(503, $e->getStatusCode());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_mismatched_credential_channel_is_rejected_by_composite_foreign_key(): void
    {
        [, $other] = $this->channel($this->tenant, 'Other sender');
        $this->expectException(QueryException::class);
        ChannelConnection::create(['channel_account_id' => $other->id, 'channel_credential_id' => $this->connection->channel_credential_id, 'provider_application_id' => $this->providerApp->id, 'waba_id' => '555', 'phone_id' => '666', 'graph_version' => 'v27.0']);
    }

    public function test_connection_snapshots_cannot_be_changed(): void
    {
        $this->expectException(\LogicException::class);
        $this->connection->update(['phone_id' => '999999']);
    }

    public function test_database_failure_after_provider_acceptance_never_causes_resubmission(): void
    {
        $m = $this->submit();
        $a = MessageAttempt::first();
        MessageAttempt::updating(function (MessageAttempt $attempt): void {
            if ($attempt->state === 'accepted') {
                throw new \RuntimeException('fictional persistence failure');
            }
        });
        try {
            app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
            $this->fail();
        } catch (\RuntimeException $e) {
            $this->assertSame('fictional persistence failure', $e->getMessage());
        }
        $this->assertSame('submitting', $a->refresh()->state);
        $this->assertSame('submitting', $m->refresh()->state);
        $this->travel(3)->minutes();
        app(DispatchMessage::class)->recoverStalled();
        app(DispatchMessage::class)->handle($this->tenant->id, $a->id);
        $this->assertSame('unknown', $a->refresh()->state);
        Http::assertSentCount(1);
    }

    public function test_revoked_membership_cancels_already_queued_attempt_before_provider(): void
    {
        $m = $this->submit();
        Membership::where('tenant_id', $this->tenant->id)->where('user_id', $this->actor->id)->update(['is_active' => false]);
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::first()->id);
        $this->assertSame('rejected', $m->refresh()->state);
        Http::assertNothingSent();
    }

    public function test_named_template_parameters_are_refused_before_message_persistence(): void
    {
        $row = $this->definition();
        $row['components'][0]['text'] = 'Reference {{reference}}';
        $this->fakeHttp(['*' => Http::response(['data' => [$row]])]);
        app(Templates::class)->sync($this->sender);
        $this->fakeHttp();
        try {
            $this->submit(['parameters' => []]);
            $this->fail();
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(0, OutboundMessage::count());
        Http::assertNothingSent();
    }
}
