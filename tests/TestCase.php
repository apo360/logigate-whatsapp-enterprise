<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->loadEnvironmentFrom('.env.testing');

        if ($app->configurationIsCached()) {
            throw new RuntimeException('Testes recusados: configuração em cache.');
        }

        // Antes de qualquer provider, retirar ligações persistentes e serviços externos.
        $app->beforeBootstrapping(RegisterProviders::class, function (Application $app): void {
            if (! $app->environment('testing')) {
                throw new RuntimeException('Testes recusados fora do ambiente testing.');
            }

            $app->make('config')->set([
                'database.default' => 'testing',
                'database.connections' => [
                    'testing' => [
                        'driver' => 'sqlite',
                        'database' => ':memory:',
                        'prefix' => '',
                        'foreign_key_constraints' => true,
                    ],
                ],
                'cache.default' => 'array',
                'session.driver' => 'array',
                'queue.default' => 'null',
                'mail.default' => 'array',
                'broadcasting.default' => 'null',
                'platform.outbound_http_enabled' => false,
            ]);
        });

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
