<?php

namespace Tests\Security;

use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\Membership;
use App\Support\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Support\OrganizationTestCase;

class TenantBoundaryTest extends OrganizationTestCase
{
    public function test_guest_cannot_access_workspace(): void
    {
        $this->getJson('/workspace/channels')->assertUnauthorized();
    }

    public function test_current_company_only_lists_its_own_channels(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        [, $own] = $this->channel($alpha, 'Alpha Only');
        [, $foreign] = $this->channel($beta, 'Beta Private');
        $this->signIn($user, $alpha);

        $this->getJson('/workspace/channels')->assertOk()->assertJsonCount(1, 'data')->assertSee($own->public_id)->assertDontSee($foreign->public_id)->assertDontSee('Beta Private');
        $this->assertNull(app(TenantContext::class)->id());
        $this->assertNull(getPermissionsTeamId());
    }

    public function test_foreign_channel_cannot_be_disabled_or_receive_credentials(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        [, $foreign] = $this->channel($beta);
        $this->signIn($user, $alpha);

        $this->postJson('/workspace/channels/'.$foreign->public_id.'/disable')->assertNotFound();
        $this->postJson('/workspace/channels/'.$foreign->public_id.'/credentials', ['access_token' => 'fictional-secret-token'])->assertNotFound();
        $this->assertSame('configured', app(TenantContext::class)->run($beta->id, fn () => $foreign->fresh()->state));
    }

    public function test_foreign_account_cannot_be_used_when_creating_a_channel(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        [$account] = $this->channel($beta);
        $this->signIn($user, $alpha);

        $this->postJson('/workspace/channels', ['account_id' => $account->public_id, 'name' => 'Attempt', 'external_phone_id' => '123456789'])->assertNotFound();
    }

    public function test_payload_cannot_select_or_override_tenant(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        $this->signIn($user, $alpha);

        $this->postJson('/workspace/accounts', ['name' => 'Account', 'external_id' => '123456789', 'environment' => 'test', 'tenant_id' => $beta->id])->assertCreated();
        $this->assertDatabaseHas('business_accounts', ['external_id' => '123456789', 'tenant_id' => $alpha->id]);
        $this->assertDatabaseMissing('business_accounts', ['external_id' => '123456789', 'tenant_id' => $beta->id]);
    }

    public function test_switching_company_clears_role_cache_for_the_same_user(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta', $user, 'viewer');
        $this->signIn($user, $alpha);
        $this->getJson('/workspace/channels')->assertOk();
        $this->post('/organizations/'.$beta->public_id.'/select')->assertRedirect(route('channels.index'));
        $this->getJson('/workspace/channels')->assertOk();
        $this->postJson('/workspace/accounts', ['name' => 'Forbidden', 'external_id' => '123456789', 'environment' => 'test'])->assertForbidden();
    }

    public function test_user_without_membership_cannot_select_another_company(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        $this->signIn($user, $alpha);
        $this->post('/organizations/'.$beta->public_id.'/select')->assertForbidden();
        $this->assertSame($alpha->id, session('tenant_id'));
    }

    public function test_revoking_membership_blocks_the_next_request_even_with_cached_roles(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $this->getJson('/workspace/channels')->assertOk();
        Membership::where('tenant_id', $tenant->id)->where('user_id', $user->id)->update(['is_active' => false]);
        $this->getJson('/workspace/channels')->assertForbidden();
    }

    public function test_suspended_tenant_cannot_be_accessed(): void
    {
        [$tenant, $user] = $this->organization();
        $this->signIn($user, $tenant);
        $tenant->update(['is_active' => false]);
        $this->getJson('/workspace/channels')->assertForbidden();
    }

    public function test_missing_context_fails_closed_for_models_and_permissions(): void
    {
        [$tenant, $user] = $this->organization();
        $this->channel($tenant);
        $this->assertSame(0, ChannelAccount::count());
        $this->assertSame(0, BusinessAccount::count());
        $this->assertFalse(Gate::forUser($user)->allows('channels.manage'));
    }

    public function test_database_rejects_cross_tenant_account_relationship(): void
    {
        [$alpha] = $this->organization();
        [$beta] = $this->organization('Beta');
        [$account] = $this->channel($beta);
        $this->expectException(QueryException::class);
        DB::table('channel_accounts')->insert(['public_id' => (string) Str::ulid(), 'tenant_id' => $alpha->id, 'business_account_id' => $account->id, 'name' => 'Bad', 'external_phone_id' => '123456789', 'state' => 'configured']);
    }

    public function test_database_rejects_role_from_another_tenant(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta] = $this->organization('Beta');
        $role = Role::where('tenant_id', $beta->id)->where('name', 'owner')->firstOrFail();
        $this->expectException(QueryException::class);
        DB::table('model_has_roles')->insert(['tenant_id' => $alpha->id, 'model_id' => $user->id, 'model_type' => $user::class, 'role_id' => $role->id]);
    }
}
