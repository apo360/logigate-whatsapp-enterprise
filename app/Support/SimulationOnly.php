<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

final class SimulationOnly
{
    public static function ensure(): void
    {
        abort_unless(app()->environment('testing') && app()->runningUnitTests() && config('messaging.mode') === 'simulated', 503, 'meta_simulation_only');
        $connections = config('database.connections');
        abort_unless(config('database.default') === 'testing' && is_array($connections) && array_keys($connections) === ['testing'] && ($connections['testing']['driver'] ?? null) === 'sqlite' && ($connections['testing']['database'] ?? null) === ':memory:' && empty($connections['testing']['url']), 503, 'meta_requires_isolated_memory_database');
        // Este bloqueio também se aplica se o HTTP da central for activado.
        Http::preventStrayRequests();
    }
}
