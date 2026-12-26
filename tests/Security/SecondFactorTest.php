<?php

namespace Tests\Security;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\OrganizationTestCase;

class SecondFactorTest extends OrganizationTestCase
{
    public function test_authenticated_user_requires_mfa_before_accessing_any_tenant(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant, mfa: false);
        $this->getJson('/workspace/channels')->assertForbidden()->assertJsonPath('error', 'mfa_required');
        $this->postJson('/organizations/'.$tenant->public_id.'/select')->assertForbidden();
    }

    public function test_successful_challenge_allows_access_but_same_code_cannot_be_replayed(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant, mfa: false);
        $code = app(Google2FA::class)->getCurrentOtp($user->two_factor_secret);
        $this->post('/security/second-factor', ['code' => $code])->assertRedirect(route('tenants.index'));
        $this->getJson('/workspace/channels')->assertOk();
        $this->post('/security/second-factor', ['code' => $code])->assertStatus(422);
        $this->assertNull(session('_old_input.code'));
    }

    public function test_enrollment_encrypts_secret_and_requires_valid_code_before_confirmation(): void
    {
        [$tenant, $user] = $this->organization();
        $user->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_version' => 0]);
        $this->signIn($user, $tenant, mfa: false);
        $response = $this->get('/security/second-factor')->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $secret = Crypt::decryptString(session('mfa_pending_secret'));
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $this->post('/security/second-factor', ['code' => $code])->assertRedirect(route('tenants.index'));
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $this->assertSame($secret, $user->fresh()->two_factor_secret);
        $this->assertStringNotContainsString($secret, json_encode(DB::table('users')->first()));
        $this->assertStringNotContainsString($secret, $user->fresh()->toJson());
        $this->assertNull(session('mfa_pending_secret'));
    }

    public function test_challenge_is_rate_limited_per_account_and_never_flashes_code(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant, mfa: false);
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($i + 1)])->post('/security/second-factor', ['code' => 'not-a-code'])->assertSessionHasErrors('code');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])->post('/security/second-factor', ['code' => 'not-a-code'])->assertStatus(429);
        $this->assertNull(session('_old_input.code'));
    }

    public function test_expired_mfa_proof_does_not_grant_access(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $this->withSession(['mfa_verified_at' => time() - 28801]);
        $this->getJson('/workspace/channels')->assertForbidden()->assertJsonPath('error', 'mfa_required');
    }

    public function test_mfa_recovery_requires_verification_and_revokes_old_sessions(): void
    {
        [$tenant, $user] = $this->organization();
        $session = $this->signIn($user, $tenant);
        $this->artisan('wae:reset-mfa', ['subject' => $user->subject])->assertFailed();
        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $this->artisan('wae:reset-mfa', ['subject' => $user->subject, '--confirm-verified' => true, '--reference' => 'CASE-001'])->assertSuccessful();
        $this->assertNull($user->fresh()->two_factor_secret);
        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_events', ['event' => 'identity.mfa_reset', 'subject_id' => $user->id]);
        $this->getJson('/workspace/channels')->assertUnauthorized();
    }
}
