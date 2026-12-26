<?php

namespace Tests\Feature\Organization;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\OrganizationTestCase;

class MemberManagementTest extends OrganizationTestCase
{
    public function test_provisioning_requires_verified_operator_and_is_idempotent(): void
    {
        $this->artisan('wae:provision-tenant', ['external_id' => 'ORG-001', 'subject' => '900001', '--name' => 'Fictional Organization'])->assertFailed();
        $this->assertSame(0, Tenant::count());
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('wae:provision-tenant', ['external_id' => 'ORG-001', 'subject' => '900001', '--name' => 'Fictional Organization', '--confirm-verified' => true])->assertSuccessful();
        }
        $this->assertSame(1, Tenant::count());
        $this->assertSame(1, User::count());
        $this->assertSame(1, Membership::count());
        $this->assertSame(4, DB::table('roles')->count());
        $this->assertDatabaseHas('memberships', ['is_owner' => true]);
        $this->assertDatabaseHas('audit_events', ['event' => 'organization.provisioned']);
    }

    public function test_owner_can_grant_and_revoke_access_for_an_existing_identity(): void
    {
        [$tenant, $owner] = $this->organization();
        $other = User::create(['issuer' => 'honga-yetu', 'subject' => '900002', 'name' => 'Other']);
        $this->signIn($owner, $tenant);
        $id = $this->postJson('/workspace/members', ['subject' => '900002', 'role' => 'operator'])->assertCreated()->json('id');
        $this->getJson('/workspace/members')->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/workspace/members/'.$id.'/revoke')->assertOk();
        $this->assertDatabaseHas('memberships', ['id' => $id, 'is_active' => false]);
    }

    public function test_administrator_cannot_grant_permissions_or_create_owner(): void
    {
        [$tenant, $admin] = $this->organization(role: 'administrator');
        $this->signIn($admin, $tenant);
        $this->getJson('/workspace/members')->assertOk();
        $this->postJson('/workspace/members', ['subject' => '900002', 'role' => 'owner'])->assertForbidden();
    }

    public function test_owner_cannot_demote_self_or_revoke_owner_through_workspace(): void
    {
        [$tenant, $owner] = $this->organization();
        $membership = Membership::where('tenant_id', $tenant->id)->where('user_id', $owner->id)->firstOrFail();
        $this->signIn($owner, $tenant);
        $this->postJson('/workspace/members', ['subject' => $owner->subject, 'role' => 'viewer'])->assertForbidden();
        $this->postJson('/workspace/members/'.$membership->id.'/revoke')->assertForbidden();
        $this->assertTrue($membership->fresh()->is_active);
    }

    public function test_member_from_another_company_cannot_be_revoked(): void
    {
        [$alpha, $user] = $this->organization();
        [$beta, $other] = $this->organization('Beta');
        $membership = Membership::where('tenant_id', $beta->id)->where('user_id', $other->id)->firstOrFail();
        $this->signIn($user, $alpha);
        $this->postJson('/workspace/members/'.$membership->id.'/revoke')->assertNotFound();
        $this->assertTrue($membership->fresh()->is_active);
    }

    public function test_user_without_granted_company_sees_no_organizations(): void
    {
        [$tenant, $user] = $this->organization();
        Membership::where('tenant_id', $tenant->id)->where('user_id', $user->id)->update(['is_active' => false]);
        $this->signIn($user);
        $this->get('/organizations')->assertOk()->assertDontSee($tenant->name)->assertSee('ainda não está associada');
    }
}
