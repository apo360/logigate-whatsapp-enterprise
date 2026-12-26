<?php

namespace App\Console\Commands;

use App\Application\Organization\PermissionCatalog;
use App\Models\AuditEvent;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class ProvisionTenant extends Command
{
    protected $signature = 'wae:provision-tenant {external_id} {subject} {--name=} {--issuer=honga-yetu} {--confirm-verified}';

    protected $description = 'Provisionar uma empresa e o seu proprietário após verificação externa pelo responsável.';

    public function handle(PermissionCatalog $catalog, TenantContext $context): int
    {
        if (! $this->option('confirm-verified')) {
            $this->error('É obrigatória a confirmação explícita de que a empresa e a conta foram verificadas.');

            return self::FAILURE;
        }
        $data = Validator::make(['external_id' => $this->argument('external_id'), 'subject' => $this->argument('subject'), 'name' => $this->option('name'), 'issuer' => $this->option('issuer')], [
            'external_id' => ['required', 'string', 'max:80'], 'subject' => ['required', 'string', 'regex:/^[1-9][0-9]{0,19}$/D'], 'name' => ['required', 'string', 'max:255'], 'issuer' => ['required', 'string', 'max:120'],
        ])->validate();
        $tenant = DB::transaction(function () use ($catalog, $context, $data): Tenant {
            $tenant = Tenant::firstOrCreate(['issuer' => $data['issuer'], 'external_id' => $data['external_id']], ['name' => $data['name']]);
            $user = User::firstOrCreate(['issuer' => $data['issuer'], 'subject' => $data['subject']], ['name' => 'Proprietário por confirmar']);
            $membership = Membership::firstOrCreate(['tenant_id' => $tenant->id, 'user_id' => $user->id], ['is_owner' => true]);
            abort_unless($membership->is_owner && $membership->is_active && $tenant->is_active && $user->is_active, 403);
            $catalog->provision($tenant);
            $context->run($tenant->id, function () use ($tenant, $user): void {
                $user->assignRole(Role::where('tenant_id', $tenant->id)->where('name', 'owner')->firstOrFail());
                AuditEvent::create(['actor_id' => null, 'event' => 'organization.provisioned', 'subject_type' => 'tenant', 'subject_id' => $tenant->id, 'metadata' => ['source' => 'verified_operator'], 'created_at' => now()]);
            });

            return $tenant;
        });
        $this->info('Empresa provisionada: '.$tenant->public_id.'. Nenhuma operação foi efectuada na central ou na Meta.');

        return self::SUCCESS;
    }
}
