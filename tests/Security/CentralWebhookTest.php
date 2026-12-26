<?php

namespace Tests\Security;

use App\Models\ExternalSession;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\OrganizationTestCase;

class CentralWebhookTest extends OrganizationTestCase
{
    private function signed(array $payload, string $type = 'user.logout', ?string $signature = null)
    {
        config(['central.webhook_secret' => 'fictional-webhook-secret']);
        $raw = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->call('POST', '/auth/central/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_HONGA_EVENT' => $type,
            'HTTP_X_HONGA_SIGNATURE' => $signature ?? hash_hmac('sha256', $raw, 'fictional-webhook-secret')], $raw);
    }

    public function test_invalid_signature_is_rejected_without_persisting_any_event(): void
    {
        $this->signed(['event_id' => 'event-001', 'honga_user_id' => '900001', 'client_session_id' => 'fictional'], signature: str_repeat('0', 64))->assertForbidden();
        $this->assertSame(0, DB::table('identity_webhook_events')->count());
    }

    public function test_missing_secret_fails_closed(): void
    {
        config(['central.webhook_secret' => null]);
        $this->postJson('/auth/central/webhook', ['event_id' => 'event-001'])->assertForbidden();
    }

    public function test_logout_revokes_only_the_matching_users_session_and_is_idempotent(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $other = ExternalSession::create(['user_id' => $user->id, 'session_hash' => hash('sha256', 'other-browser'), 'access_token' => 'fictional-other-token', 'expires_at' => now()->addHour()]);
        $payload = ['event_id' => 'event-001', 'honga_user_id' => $user->subject, 'client_session_id' => $session->id];
        $this->signed($payload)->assertStatus(202);
        $revokedAt = $session->fresh()->getRawOriginal('revoked_at');
        $this->signed($payload)->assertStatus(202)->assertJsonPath('status', 'duplicate');
        $this->assertSame(1, DB::table('identity_webhook_events')->count());
        $this->assertSame(1, DB::table('audit_events')->where('event', 'central.user.logout')->count());
        $this->assertSame($revokedAt, $session->fresh()->getRawOriginal('revoked_at'));
        $this->assertNull($other->fresh()->revoked_at);
        $this->getJson('/workspace/channels')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_revocation_and_deletion_never_affect_another_subject(): void
    {
        [$tenant, $user] = $this->organization();
        [$foreign, $other] = $this->organization('Beta');
        $target = $this->signIn($user, $tenant);
        $unrelated = ExternalSession::create(['user_id' => $other->id, 'session_hash' => hash('sha256', 'unrelated-browser'), 'access_token' => 'fictional-unrelated-token', 'expires_at' => now()->addHour()]);
        $this->signed(['event_id' => 'event-001', 'event' => 'session.revoked', 'honga_user_id' => $user->subject], 'session.revoked')->assertStatus(202);
        $this->assertNotNull($target->fresh()->revoked_at);
        $this->assertNull($unrelated->fresh()->revoked_at);
        $this->signed(['event_id' => 'event-002', 'event' => 'user.deleted', 'honga_user_id' => $user->subject], 'user.deleted')->assertStatus(202);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_same_event_id_with_different_body_is_a_conflict(): void
    {
        $this->signed(['event_id' => 'event-001', 'event' => 'user.updated', 'honga_user_id' => '900001'], 'user.updated')->assertStatus(202);
        $this->signed(['event_id' => 'event-001', 'event' => 'user.updated', 'honga_user_id' => '900002'], 'user.updated')->assertStatus(409);
        $this->assertSame(1, DB::table('identity_webhook_events')->count());
    }

    public function test_unknown_events_do_not_store_profile_contents_or_create_access(): void
    {
        $payload = ['event_id' => 'event-001', 'event' => 'user.updated', 'honga_user_id' => '900001', 'data' => ['name' => 'fictional-unnecessary-profile']];
        $this->signed($payload, 'user.updated')->assertStatus(202)->assertJsonPath('status', 'ignored');
        $this->assertStringNotContainsString('fictional-unnecessary-profile', json_encode(DB::table('identity_webhook_events')->get()));
        $this->assertSame(0, Membership::count());
    }

    public function test_modified_bytes_do_not_pass_signature_validation(): void
    {
        $payload = ['event_id' => 'event-001', 'event' => 'session.revoked', 'honga_user_id' => '900001'];
        $oldSignature = hash_hmac('sha256', json_encode($payload), 'fictional-webhook-secret');
        $this->signed([...$payload, 'honga_user_id' => '900002'], 'session.revoked', $oldSignature)->assertForbidden();
    }

    public function test_logout_session_from_another_user_is_not_revoked(): void
    {
        [$tenant, $user] = $this->organization();
        [$foreign, $other] = $this->organization('Beta');
        $session = $this->signIn($other, $foreign);
        $this->signed(['event_id' => 'event-001', 'honga_user_id' => $user->subject, 'client_session_id' => $session->id])->assertStatus(202);
        $this->assertNull($session->fresh()->revoked_at);
    }

    public function test_transient_storage_failure_requests_redelivery(): void
    {
        DB::partialMock()->shouldReceive('transaction')->once()->andThrow(new \RuntimeException('fictional-storage-failure'));
        $this->signed(['event_id' => 'event-001', 'event' => 'session.revoked', 'honga_user_id' => '900001'], 'session.revoked')
            ->assertStatus(503)->assertHeader('Retry-After', '10')->assertDontSee('fictional-storage-failure');
    }
}
