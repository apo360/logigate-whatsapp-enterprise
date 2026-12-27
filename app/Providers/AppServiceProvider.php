<?php

namespace App\Providers;

use App\Application\Organization\PermissionCatalog;
use App\Domain\Erp\MaterialProvider;
use App\Domain\Identity\CentralIdentityProvider;
use App\Domain\Inbox\MediaProvider;
use App\Domain\Messaging\MessagingProvider;
use App\Domain\Messaging\TemplateProvider;
use App\Domain\System\SystemStatus;
use App\Http\Middleware\LivewireWorkspace;
use App\Http\Middleware\RequireSecondFactor;
use App\Http\Middleware\ValidateCentralSession;
use App\Infrastructure\Erp\HttpMaterialProvider;
use App\Infrastructure\Identity\HongaIdentityProvider;
use App\Infrastructure\Inbox\MetaMediaProvider;
use App\Infrastructure\Messaging\MetaClient;
use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\OutboundMessage;
use App\Models\User;
use App\Observers\OutboundMessageObserver;
use App\Policies\BusinessAccountPolicy;
use App\Policies\ChannelAccountPolicy;
use App\Support\AutomationContext;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SystemStatus::class, fn (): SystemStatus => new SystemStatus(
            name: (string) config('app.name'), version: (string) config('platform.version'), stage: (string) config('platform.stage'),
        ));
        $this->app->scoped(TenantContext::class);
        $this->app->scoped(AutomationContext::class);
        $this->app->bind(MediaProvider::class, MetaMediaProvider::class);
        $this->app->bind(MaterialProvider::class, HttpMaterialProvider::class);
        $this->app->bind(MessagingProvider::class, MetaClient::class);
        $this->app->bind(TemplateProvider::class, MetaClient::class);
        $this->app->bind(CentralIdentityProvider::class, HongaIdentityProvider::class);
    }

    public function boot(): void
    {
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)->middleware(['web', LivewireWorkspace::class]));
        Livewire::addPersistentMiddleware([ValidateCentralSession::class, RequireSecondFactor::class]);
        OutboundMessage::observe(OutboundMessageObserver::class);
        if (! config('platform.outbound_http_enabled', false)) {
            Http::preventStrayRequests();
        }
        Gate::policy(BusinessAccount::class, BusinessAccountPolicy::class);
        Gate::policy(ChannelAccount::class, ChannelAccountPolicy::class);
        foreach (PermissionCatalog::ALL as $permission) {
            Gate::define($permission, fn (User $user): bool => app(TenantContext::class)->permits($user, $permission));
        }
        RateLimiter::for('second-factor', fn (Request $request) => Limit::perMinute(5)->by('mfa:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('central-login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
