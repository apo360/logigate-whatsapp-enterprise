<?php

namespace App\Application\Organization;

use App\Models\AuditEvent;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

final class ManageMembers
{
    public function assign(User $actor, string $subject, string $roleName): Membership
    {
        Gate::forUser($actor)->authorize('members.manage');
        abort_unless(in_array($roleName, ['administrator', 'operator', 'viewer'], true), 422);
        $tenantId = app(TenantContext::class)->id();
        $tenant = Tenant::findOrFail($tenantId);
        $user = User::where('issuer', $tenant->issuer)->where('subject', $subject)->where('is_active', true)->firstOrFail();
        abort_if($user->id === $actor->id, 403);

        return DB::transaction(function () use ($actor, $user, $tenantId, $roleName): Membership {
            Tenant::whereKey($tenantId)->lockForUpdate()->firstOrFail();
            $membership = Membership::firstOrCreate(['tenant_id' => $tenantId, 'user_id' => $user->id]);
            abort_if($membership->is_owner, 403);
            $membership->update(['is_active' => true]);
            $role = Role::where('tenant_id', $tenantId)->where('name', $roleName)->where('guard_name', 'web')->firstOrFail();
            $user->unsetRelation('roles')->unsetRelation('permissions')->syncRoles([$role]);
            AuditEvent::create(['actor_id' => $actor->id, 'event' => 'membership.assigned', 'subject_type' => 'membership', 'subject_id' => $membership->id, 'metadata' => ['role' => $roleName], 'created_at' => now()]);

            return $membership;
        });
    }

    public function revoke(User $actor, int $id): void
    {
        Gate::forUser($actor)->authorize('members.manage');
        DB::transaction(function () use ($actor, $id): void {
            $tenantId = app(TenantContext::class)->id();
            Tenant::whereKey($tenantId)->lockForUpdate()->firstOrFail();
            $membership = Membership::where('tenant_id', $tenantId)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($membership->user_id === $actor->id || $membership->is_owner, 403);
            $membership->update(['is_active' => false]);
            AuditEvent::create(['actor_id' => $actor->id, 'event' => 'membership.revoked', 'subject_type' => 'membership', 'subject_id' => $membership->id, 'metadata' => [], 'created_at' => now()]);
        });
    }
}
