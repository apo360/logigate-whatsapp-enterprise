<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);

// A chave de testes é efémera; nunca é lida do ambiente de desenvolvimento.
$forced = [
    'APP_ENV' => 'testing',
    'APP_DEBUG' => 'false',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'APP_NAME' => 'Logigate WhatsApp Enterprise',
    'APP_CONFIG_CACHE' => 'bootstrap/cache/config.php',
    'APP_SERVICES_CACHE' => 'bootstrap/cache/services.php',
    'APP_PACKAGES_CACHE' => 'bootstrap/cache/packages.php',
    'APP_ROUTES_CACHE' => 'bootstrap/cache/routes-v7.php',
    'APP_EVENTS_CACHE' => 'bootstrap/cache/events.php',
    'VIEW_COMPILED_PATH' => $root.'/storage/framework/testing/views',
    'DB_CONNECTION' => 'testing',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'null',
    'MAIL_MAILER' => 'array',
    'OUTBOUND_HTTP_ENABLED' => 'false',
];

if (is_file($root.'/'.$forced['APP_CONFIG_CACHE'])) {
    throw new RuntimeException('Testes recusados: existe configuração Laravel em cache.');
}

if (! is_dir($forced['VIEW_COMPILED_PATH'])) {
    mkdir($forced['VIEW_COMPILED_PATH'], 0775, true);
}

foreach ($forced as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
