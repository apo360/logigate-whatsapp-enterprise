<?php

namespace App\Providers;

use App\Domain\System\SystemStatus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SystemStatus::class, fn (): SystemStatus => new SystemStatus(
            name: (string) config('app.name'),
            version: (string) config('platform.version'),
            stage: (string) config('platform.stage'),
        ));
    }

    public function boot(): void
    {
        if (! config('platform.outbound_http_enabled', false)) {
            Http::preventStrayRequests();
        }
    }
}
