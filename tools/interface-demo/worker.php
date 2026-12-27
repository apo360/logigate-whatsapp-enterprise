<?php

use Tests\Support\InterfaceDemoFixture;

// CLI-only, isolated test kernel. No .env, persistent database or production login.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(dirname(__DIR__, 2));
require 'tests/bootstrap.php';
$fixture = new InterfaceDemoFixture('fixture');
try {
    $fixture->boot();
    fwrite(STDOUT, json_encode(['ready' => true])."\n");
    fflush(STDOUT);
} catch (Throwable $e) {
    fwrite(STDERR, 'Demo boot failed: '.$e->getMessage()."\n");
    exit(1);
}
while (($line = fgets(STDIN)) !== false) {
    try {
        $result = $fixture->browser(json_decode($line, true, 64, JSON_THROW_ON_ERROR));
    } catch (Throwable $e) {
        fwrite(STDERR, get_class($e).': '.$e->getMessage()."\n");
        $result = ['status' => 500, 'headers' => ['content-type' => ['text/plain']], 'body' => base64_encode('Erro na demonstração isolada. Consultar o log local.')];
    }
    fwrite(STDOUT, json_encode($result, JSON_THROW_ON_ERROR)."\n");
    fflush(STDOUT);
}
