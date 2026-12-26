<?php

namespace Tests\Feature\Foundation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class DatabaseIsolationTest extends TestCase
{
    public function test_only_the_in_memory_database_is_available_to_tests(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame(['testing'], array_keys(config('database.connections')));
        $this->assertSame('testing', DB::getDefaultConnection());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('sqlite', DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));

        $this->expectException(InvalidArgumentException::class);
        DB::connection('mysql');
    }

    public function test_framework_migrations_run_only_in_the_ephemeral_database(): void
    {
        $this->assertSame(':memory:', DB::connection('testing')->getDatabaseName());

        $this->artisan('migrate', ['--database' => 'testing', '--force' => true])->assertSuccessful();

        foreach (['migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'] as $table) {
            $this->assertTrue(Schema::connection('testing')->hasTable($table));
        }

        $this->assertFalse(Schema::connection('testing')->hasTable('users'));
        $this->assertFalse(Schema::connection('testing')->hasTable('empresa_integracoes'));
        $this->assertFalse(Schema::connection('testing')->hasTable('portal_access_notifications'));
    }
}
