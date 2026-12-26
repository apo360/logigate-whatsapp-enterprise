<?php

namespace Tests\Feature\Channels;

use App\Models\AuditEvent;
use App\Models\ChannelCredential;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\OrganizationTestCase;

class ChannelManagementTest extends OrganizationTestCase
{
    public function test_company_can_register_multiple_numbers_without_contacting_meta(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $account = $this->postJson('/workspace/accounts', ['name' => 'Fictional WABA', 'external_id' => '10001', 'environment' => 'test'])->assertCreated()->json('id');
        foreach (['20001', '20002'] as $number) {
            $this->postJson('/workspace/channels', ['account_id' => $account, 'name' => 'Number '.$number, 'external_phone_id' => $number, 'phone_e164' => '+15550000002'])->assertCreated()->assertJsonPath('provider_verified', false);
        }
        $this->getJson('/workspace/channels')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.state', 'configured');
        Http::assertNotSent(fn ($request) => ! str_starts_with($request->url(), 'https://central.example.test/'));
    }

    public function test_credentials_are_encrypted_versioned_and_never_returned_or_audited(): void
    {
        [$tenant, $user] = $this->organization();
        [, $channel] = $this->channel($tenant);
        $this->signIn($user, $tenant);
        foreach (['fictional-meta-secret-one', 'fictional-meta-secret-two'] as $token) {
            $this->postJson('/workspace/channels/'.$channel->public_id.'/credentials', ['access_token' => $token])->assertOk()->assertDontSee($token);
        }
        app(TenantContext::class)->run($tenant->id, function (): void {
            $credentials = ChannelCredential::orderBy('version')->get();
            $this->assertCount(2, $credentials);
            $this->assertNotNull($credentials[0]->revoked_at);
            $this->assertNull($credentials[1]->revoked_at);
            $this->assertSame('fictional-meta-secret-two', $credentials[1]->access_token);
            $this->assertStringNotContainsString('fictional-meta-secret', $credentials->toJson());
            $this->assertStringNotContainsString('fictional-meta-secret', AuditEvent::get()->toJson());
        });
        $this->assertStringNotContainsString('fictional-meta-secret', json_encode(DB::table('channel_credentials')->get()));
        $this->getJson('/workspace/channels')->assertOk()->assertJsonPath('data.0.credential_status', 'stored')->assertDontSee('fictional-meta-secret');
        $this->get('/workspace/channels')->assertOk()->assertDontSee('fictional-meta-secret');
    }

    public function test_viewer_cannot_change_channels_credentials_or_members(): void
    {
        [$tenant, $user] = $this->organization('Alpha', role: 'viewer');
        [, $channel] = $this->channel($tenant);
        $this->signIn($user, $tenant);
        $this->getJson('/workspace/channels')->assertOk();
        $this->postJson('/workspace/accounts', [])->assertForbidden();
        $this->postJson('/workspace/channels', [])->assertForbidden();
        $this->postJson('/workspace/channels/'.$channel->public_id.'/credentials', ['access_token' => 'fictional-secret-token'])->assertForbidden();
        $this->postJson('/workspace/channels/'.$channel->public_id.'/disable')->assertForbidden();
        $this->getJson('/workspace/members')->assertForbidden();
    }

    public function test_validation_does_not_flash_access_token_back_into_session(): void
    {
        [$tenant, $user] = $this->organization();
        [, $channel] = $this->channel($tenant);
        $this->signIn($user, $tenant);
        $this->post('/workspace/channels/'.$channel->public_id.'/credentials', ['access_token' => 'fictional-never-flash', 'expires_at' => 'bad-date'])->assertSessionHasErrors('expires_at');
        $this->assertNull(session('_old_input.access_token'));
    }

    public function test_disabled_channel_keeps_existing_credentials_and_history(): void
    {
        [$tenant, $user] = $this->organization();
        [, $channel] = $this->channel($tenant);
        $this->signIn($user, $tenant);
        $this->postJson('/workspace/channels/'.$channel->public_id.'/credentials', ['access_token' => 'fictional-meta-secret'])->assertOk();
        $this->postJson('/workspace/channels/'.$channel->public_id.'/disable')->assertOk();
        $this->assertDatabaseHas('channel_accounts', ['id' => $channel->id, 'state' => 'disabled']);
        $this->assertSame(1, DB::table('channel_credentials')->count());
        $this->assertDatabaseHas('audit_events', ['event' => 'channel.disabled', 'subject_id' => $channel->id]);
    }

    public function test_expired_credential_is_reported_without_claiming_provider_connection(): void
    {
        [$tenant, $user] = $this->organization();
        [, $channel] = $this->channel($tenant);
        app(TenantContext::class)->run($tenant->id, fn () => ChannelCredential::create(['channel_account_id' => $channel->id, 'version' => 1, 'access_token' => 'fictional-expired-token', 'expires_at' => now()->subMinute(), 'created_by' => $user->id]));
        $this->signIn($user, $tenant);
        $this->getJson('/workspace/channels')->assertOk()->assertJsonPath('data.0.credential_status', 'expired')->assertJsonPath('data.0.provider_verified', false);
    }
}
