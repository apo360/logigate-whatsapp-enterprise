<?php

namespace App\Application\Organization;

use App\Models\Tenant;
use App\Support\TenantContext;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class PermissionCatalog
{
    public const ALL = ['channels.view', 'channels.manage', 'credentials.manage', 'members.view', 'members.manage', 'templates.view', 'templates.manage', 'messages.view', 'messages.submit'];

    public function provision(Tenant $tenant): void
    {
        app(TenantContext::class)->run($tenant->id, function () use ($tenant): void {
            foreach (self::ALL as $name) {
                Permission::findOrCreate($name, 'web');
            }
            foreach (['owner' => self::ALL, 'administrator' => ['channels.view', 'channels.manage', 'credentials.manage', 'members.view', 'templates.view', 'templates.manage', 'messages.view', 'messages.submit'], 'operator' => ['channels.view', 'templates.view', 'messages.view', 'messages.submit'], 'viewer' => ['channels.view', 'templates.view', 'messages.view']] as $name => $permissions) {
                Role::firstOrCreate(['tenant_id' => $tenant->id, 'name' => $name, 'guard_name' => 'web'])->syncPermissions($permissions);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
