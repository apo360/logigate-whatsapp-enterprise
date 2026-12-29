<?php

// Explicitly scoped bootstrap of a new, empty database on the dedicated EC2.
declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;

require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
if ($app->configurationIsCached()) {
    fwrite(STDERR, "Cached configuration refused.\n");
    exit(1);
}
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$expected = '/app/database/runtime/enterprise-test.sqlite';
if (! $app->environment('staging') || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== $expected
    || config('database.connections.sqlite.url') || ! is_file($expected)
    || config('central.enabled') || config('messaging.mode') !== 'simulated') {
    fwrite(STDERR, "Dedicated staging database and blocked transport required.\n");
    exit(1);
}
$code = $kernel->call('migrate', ['--database' => 'sqlite', '--force' => true, '--no-interaction' => true]);
echo $kernel->output();
exit($code);
