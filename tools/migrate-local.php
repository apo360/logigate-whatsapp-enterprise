<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
if ($app->configurationIsCached()) {
    fwrite(STDERR, "Operação recusada: existe configuração em cache.\n");
    exit(1);
}
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$normalize = static function (string $path): string {
    $path = str_replace('\\', '/', $path);

    return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
};
$base = realpath($app->basePath());
$configured = config('database.connections.sqlite.database');
$expected = $base.'/database/development.sqlite';
$resolved = is_string($configured) ? realpath($configured) : false;
if (! $app->environment('local') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.url')
    || ! $base || ! $resolved || $normalize($resolved) !== $normalize($expected)
    || $normalize(realpath(dirname($resolved)) ?: '') !== $normalize($base.'/database')) {
    fwrite(STDERR, "Operação recusada: só é permitido o SQLite local exclusivo deste projecto.\n");
    exit(1);
}
$code = $kernel->call('migrate', ['--database' => 'sqlite', '--force' => true, '--no-interaction' => true]);
fwrite(STDOUT, $kernel->output());
exit($code);
