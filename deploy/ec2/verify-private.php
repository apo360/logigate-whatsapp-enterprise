<?php

declare(strict_types=1);

use App\Support\SimulationOnly;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$expected = '/app/database/runtime/enterprise-test.sqlite';
if (! $app->environment('staging') || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== $expected
    || config('database.connections.sqlite.url')) {
    fwrite(STDERR, "Verification refused outside the dedicated staging database.\n");
    exit(1);
}
$tables = array_column(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"), 'name');
$rows = 0;
foreach ($tables as $table) {
    if ($table !== 'migrations') {
        $rows += DB::table($table)->count();
    }
}
$blocked = false;
try {
    SimulationOnly::ensure();
} catch (HttpExceptionInterface $exception) {
    $blocked = $exception->getStatusCode() === 503;
}
$checks = [
    'environment' => $app->environment(),
    'php_version' => PHP_VERSION,
    'database_path_is_exclusive' => true,
    'tables' => count($tables),
    'operational_rows' => $rows,
    'foreign_key_violations' => count(DB::select('PRAGMA foreign_key_check')),
    'central_disabled' => ! config('central.enabled'),
    'outbound_http_disabled' => ! config('platform.outbound_http_enabled'),
    'messaging_mode' => config('messaging.mode'),
    'simulation_guard_blocks_staging' => $blocked,
    'application_key_present' => is_string(config('app.key')) && strlen(config('app.key')) > 32,
    'central_credentials_absent' => ! config('central.client_secret') && ! config('central.webhook_secret'),
];
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
if (count($tables) !== 67 || $rows !== 0 || ! $blocked || ! $checks['central_disabled'] || ! $checks['outbound_http_disabled'] || $checks['foreign_key_violations'] !== 0) {
    exit(1);
}
