<?php

namespace Tests\Feature\Organization;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\OrganizationTestCase;

class SchemaRollbackTest extends OrganizationTestCase
{
    public function test_new_schema_can_be_rolled_back_and_reapplied_only_in_memory(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate:rollback', ['--database' => 'testing', '--force' => true])->assertSuccessful();
        foreach (['users', 'tenants', 'memberships', 'roles', 'channel_accounts', 'channel_credentials', 'identity_webhook_events'] as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }
        $this->artisan('migrate', ['--database' => 'testing', '--force' => true])->assertSuccessful();
        [$tenant] = $this->organization();
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id]);
    }
}
