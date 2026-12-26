<?php

namespace Tests\Unit;

use App\Application\System\Queries\GetSystemStatus;
use App\Domain\System\SystemStatus;
use PHPUnit\Framework\TestCase;

class SystemStatusTest extends TestCase
{
    public function test_system_query_can_run_without_booting_laravel_or_accessing_database(): void
    {
        $status = new SystemStatus('Fictional application', '0.0.0', 'foundation');

        $this->assertSame($status, (new GetSystemStatus($status))->execute());
    }
}
