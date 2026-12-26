<?php

namespace Tests\Feature\Identity;

use App\Domain\Identity\CentralAccount;
use App\Domain\Identity\CentralLogin;
use App\Models\ExternalSession;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\OrganizationTestCase;

class CentralIdentityTest extends OrganizationTestCase
{
    private function oauthFakes(string $subject = '900001', string $email = 'person@example.test'): void
    {
        $this->fakeHttp([
            'https://central.example.test/oauth/token' => Http::response(['access_token' => 'fictional-oauth-token', 'token_type' => 'Bearer', 'expires_in' => 3600, 'honga_session_id' => 'fictional-central-session', 'user' => ['id' => $subject, 'nome' => 'Person', 'email' => $email]]),
            'https://central.example.test/api/v1/auth/sessions' => Http::response(['estado' => 'ok']),
        ]);
    }

    public function test_disabled_central_cannot_start_oauth_or_make_requests(): void
    {
        config(['central.enabled' => false]);
        $this->fakeHttp();
        $this->get('/auth/central/redirect')->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_oauth_checks_state_expiry_and_single_use_before_exchange(): void
    {
        $this->fakeHttp();
        $this->get('/auth/central/redirect')->assertRedirect();
        $pending = session('oauth_pending');
        $this->get('/auth/central/callback?state=wrong&code=fictional')->assertForbidden();
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertForbidden();
        $this->get('/auth/central/redirect');
        $pending = session('oauth_pending');
        $this->withSession(['oauth_pending' => [...$pending, 'expires_at' => time() - 1]]);
        session()->save();
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_oauth_creates_identity_by_issuer_subject_and_stores_token_encrypted(): void
    {
        $this->oauthFakes();
        $this->get('/auth/central/redirect')->assertRedirect();
        $pending = session('oauth_pending');
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertRedirect(route('mfa.show'));
        $user = User::where('issuer', 'honga-yetu')->where('subject', '900001')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, Membership::count());
        $session = ExternalSession::firstOrFail();
        $this->assertSame('fictional-oauth-token', $session->access_token);
        $this->assertStringNotContainsString('fictional-oauth-token', $session->toJson());
        $this->assertStringNotContainsString('fictional-oauth-token', json_encode(DB::table('external_sessions')->first()));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/oauth/token') && isset($request['code_verifier']) && $request['client_id'] === 'wae-fictional');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/api/v1/auth/sessions') && $request['client_session_id'] === $session->id);
    }

    public function test_matching_email_never_merges_another_external_identity(): void
    {
        $other = User::create(['issuer' => 'different-authority', 'subject' => '900001', 'name' => 'Other', 'email' => 'person@example.test']);
        $this->oauthFakes();
        $this->get('/auth/central/redirect');
        $pending = session('oauth_pending');
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertRedirect();
        $this->assertSame(2, User::count());
        $this->assertNotSame($other->id, auth()->id());
        $this->assertSame(0, Membership::count());
    }

    public function test_expired_session_is_rejected_without_contacting_central(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $session->update(['expires_at' => now()->subSecond()]);
        $this->getJson('/organizations')->assertUnauthorized();
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_invalid_token_revokes_local_access(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $this->fakeHttp(['https://central.example.test/*' => Http::response(['error' => 'invalid_token'], 401)]);
        $this->getJson('/organizations')->assertUnauthorized();
        $this->assertGuest();
        $this->assertNotNull($session->fresh()->revoked_at);
    }

    public function test_unavailable_central_never_grants_offline_access(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $this->fakeHttp(['https://central.example.test/*' => Http::response(['error' => 'unavailable'], 503)]);
        $this->getJson('/workspace/channels')->assertStatus(503)->assertExactJson(['error' => 'central_unavailable']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_subject_mismatch_rejects_the_session(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $this->fakeHttp(['https://central.example.test/*' => Http::response(['valid' => true, 'user' => ['id' => '999999999999', 'nome' => 'Other', 'email' => 'other@example.test']])]);
        $this->getJson('/organizations')->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_browser_session_binding_cannot_be_reused_in_another_session(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $session->update(['session_hash' => hash('sha256', 'fictional-other-browser')]);
        $this->getJson('/organizations')->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_logout_always_ends_local_session_during_remote_failure(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $this->fakeHttp(['https://central.example.test/*' => Http::response([], 503)]);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertNull(session('tenant_id'));
        $this->assertNull(session('mfa_user_id'));
    }

    public function test_error_response_never_exposes_raw_provider_credentials_or_payload(): void
    {
        $this->oauthFakes();
        $this->fakeHttp(['https://central.example.test/oauth/token' => Http::response(['error' => 'invalid_client', 'error_description' => 'fictional-sensitive-provider-detail'], 400)]);
        $this->get('/auth/central/redirect');
        $pending = session('oauth_pending');
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertUnauthorized()->assertDontSee('fictional-sensitive-provider-detail')->assertDontSee('fictional-central-secret');
        $this->assertGuest();
    }

    public function test_token_response_without_expiration_does_not_create_a_session(): void
    {
        $this->fakeHttp(['https://central.example.test/*' => Http::response(['access_token' => 'fictional-bad-token', 'token_type' => 'Bearer', 'user' => ['id' => '900001', 'nome' => 'Person']])]);
        $this->get('/auth/central/redirect');
        $pending = session('oauth_pending');
        $this->get('/auth/central/callback?state='.$pending['state'].'&code=fictional')->assertUnauthorized();
        $this->assertSame(0, ExternalSession::count());
    }

    public function test_token_dto_does_not_serialize_the_secret(): void
    {
        $login = new CentralLogin(new CentralAccount('900001', 'Person', null), 'fictional-private-token', 3600, null);
        $this->assertStringNotContainsString('fictional-private-token', json_encode($login));
        $this->assertStringNotContainsString('fictional-private-token', print_r($login->__debugInfo(), true));
    }

    public function test_unknown_identity_session_does_not_revoke_another_users_session(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta, $other] = $this->organization('Beta');
        $foreign = $this->signIn($other, $beta);
        $this->signIn($user, $alpha);
        $this->withSession(['identity_session' => $foreign->id]);
        $this->getJson('/organizations')->assertUnauthorized();
        $this->assertNull($foreign->fresh()->revoked_at);
    }
}
