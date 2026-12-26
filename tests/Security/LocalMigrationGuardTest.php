<?php

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class LocalMigrationGuardTest extends TestCase
{
    public function test_local_migration_runner_refuses_production_before_database_access(): void
    {
        $process = new Process([PHP_BINARY, 'tools/migrate-local.php'], dirname(__DIR__, 2), ['APP_ENV' => 'production', 'DB_CONNECTION' => 'mysql', 'DB_URL' => 'mysql://fictional:fictional@127.0.0.1:1/forbidden', 'DB_DATABASE' => 'forbidden']);
        $process->run();
        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('Operação recusada', $process->getErrorOutput());
    }
}
