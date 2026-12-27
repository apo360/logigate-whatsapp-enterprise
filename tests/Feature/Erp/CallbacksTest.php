<?php

namespace Tests\Feature\Erp;

use App\Application\Erp\PauseIntegration;
use App\Application\Erp\PublishStatusEvents;
use App\Application\Messaging\DispatchMessage;
use App\Models\AuditEvent;
use App\Models\ErpStatusEvent;
use App\Models\ErpSubmission;
use App\Models\MessageAttempt;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ErpTestCase;

class CallbacksTest extends ErpTestCase
{
    private function accepted(): void
    {
        $this->erpPost()->assertAccepted();
        app(DispatchMessage::class)->handle($this->tenant->id, MessageAttempt::withoutGlobalScopes()->first()->id);
    }

    public function test_status_events_are_signed_over_exact_body_with_domain_separation(): void
    {
        $this->accepted();
        $this->assertSame(3, app(PublishStatusEvents::class)->publish());
        Http::assertSent(function ($r) {
            if (! str_contains($r->url(), '/status-events')) {
                return false;
            }$t = $r->header('X-WAE-Timestamp')[0];
            $id = $r->header('X-WAE-Event-Id')[0];

            return $r->hasHeader('X-WAE-Signature', 'sha256='.hash_hmac('sha256', 'status.'.$t.'.'.$id.'.'.$r->body(), $this->sharedSecret)) && $r->hasHeader('X-WAE-Integration', $this->integration->public_id);
        });
        $this->assertSame(0, app(PublishStatusEvents::class)->publish());
        $this->assertNull(app(TenantContext::class)->id());
    }

    public function test_callback_failures_retry_same_event_id_with_backoff(): void
    {
        $this->erpPost()->assertAccepted();
        $this->fakeHttp(['*' => Http::response([], 503)]);
        $this->assertSame(0, app(PublishStatusEvents::class)->publish());
        $e = ErpStatusEvent::withoutGlobalScopes()->first();
        $id = $e->event_id;
        $this->assertSame('pending', $e->state);
        $this->assertSame(0, app(PublishStatusEvents::class)->publish());
        $this->travel(3)->seconds();
        $this->fakeHttp(['*' => Http::response(['status' => 'processed'])]);
        $this->assertSame(1, app(PublishStatusEvents::class)->publish());
        $this->assertSame($id, $e->refresh()->event_id);
        $this->assertSame(2, $e->deliveries);
    }

    public function test_definite_callback_rejection_is_retained_for_manual_recovery(): void
    {
        $this->erpPost()->assertAccepted();
        $this->fakeHttp(['*' => Http::response([], 422)]);
        $this->assertSame(0, app(PublishStatusEvents::class)->publish());
        $this->assertSame('failed', ErpStatusEvent::withoutGlobalScopes()->first()->state);
    }

    public function test_expired_publication_lease_can_replay_event_without_changing_identity(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->run($this->tenant->id, function () {
            ErpStatusEvent::first()->update(['state' => 'publishing', 'lease_token' => (string) Str::uuid(), 'lease_until' => now()->subSecond()]);
        });
        $this->assertSame(1, app(PublishStatusEvents::class)->publish());
    }

    public function test_callback_history_and_version_remain_after_transport_is_paused(): void
    {
        $this->accepted();
        app(TenantContext::class)->run($this->tenant->id, fn () => $this->integration->update(['accepting' => false, 'dispatch_paused' => true, 'epoch' => 2]));
        $this->assertSame(3, app(PublishStatusEvents::class)->publish());
        $versions = ErpStatusEvent::withoutGlobalScopes()->orderBy('state_version')->pluck('state_version')->all();
        $this->assertSame([1, 2, 3], $versions);
    }

    public function test_rollback_is_audited_idempotent_and_does_not_reassign_existing_attempts(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->set($this->tenant->id);
        $service = app(PauseIntegration::class);
        $service->handle($this->integration, $this->actor, 'CASE-ROLLBACK-1');
        $service->handle($this->integration, $this->actor, 'CASE-ROLLBACK-1');
        $this->assertSame(2, $this->integration->refresh()->epoch);
        $this->assertFalse($this->integration->accepting);
        $this->assertTrue($this->integration->dispatch_paused);
        $this->assertSame(1, ErpSubmission::first()->epoch);
        $this->assertSame(2, AuditEvent::where('event', 'erp.integration.paused')->count());
    }

    public function test_event_body_is_immutable_across_publication_attempts(): void
    {
        $this->erpPost()->assertAccepted();
        app(TenantContext::class)->set($this->tenant->id);
        $this->expectException(\LogicException::class);
        ErpStatusEvent::first()->update(['payload' => ['changed' => true]]);
    }
}
