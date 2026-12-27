<?php

namespace App\Application\Organization;

use App\Models\Tenant;
use App\Support\TenantContext;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class PermissionCatalog
{
    public const ALL = ['channels.view', 'channels.manage', 'credentials.manage', 'members.view', 'members.manage', 'templates.view', 'templates.manage', 'messages.view', 'messages.submit', 'conversations.view', 'conversations.reply', 'conversations.assign', 'conversations.manage', 'crm.view', 'crm.manage', 'campaigns.view', 'campaigns.manage', 'campaigns.approve', 'automations.manage'];

    public function provision(Tenant $tenant): void
    {
        app(TenantContext::class)->run($tenant->id, function () use ($tenant): void {
            foreach (self::ALL as $name) {
                Permission::findOrCreate($name, 'web');
            }
            foreach (['owner' => self::ALL, 'administrator' => array_values(array_diff(self::ALL, ['members.manage'])), 'operator' => ['channels.view', 'templates.view', 'messages.view', 'messages.submit', 'conversations.view', 'conversations.reply', 'conversations.assign', 'crm.view', 'crm.manage', 'campaigns.view'], 'viewer' => ['channels.view', 'templates.view', 'messages.view', 'conversations.view', 'crm.view', 'campaigns.view']] as $name => $permissions) {
                Role::firstOrCreate(['tenant_id' => $tenant->id, 'name' => $name, 'guard_name' => 'web'])->syncPermissions($permissions);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });
    }
}
