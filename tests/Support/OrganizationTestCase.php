<?php

namespace Tests\Support;

use App\Application\Organization\PermissionCatalog;
use App\Models\BusinessAccount;
use App\Models\ChannelAccount;
use App\Models\ExternalSession;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

abstract class OrganizationTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.testing.database'));
        $this->artisan('migrate', ['--database' => 'testing', '--force' => true])->assertSuccessful();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->configureCentral();
    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        // O cliente de testes acompanha a rotação do cookie como um navegador real.
        $cookie = $response->getCookie(config('session.cookie'));
        if ($cookie) {
            $this->withCookie($cookie->getName(), $cookie->getValue());
        }

        return $response;
    }

    protected function fakeHttp(array $responses = []): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake($responses);
    }

    protected function configureCentral(): void
    {
        config(['central.enabled' => true, 'central.issuer' => 'honga-yetu', 'central.url' => 'https://central.example.test', 'central.client_id' => 'wae-fictional', 'central.client_secret' => 'fictional-central-secret', 'central.redirect_uri' => 'http://localhost/auth/central/callback']);
    }

    /** @return array{Tenant, User} */
    protected function organization(string $name = 'Alpha', ?User $user = null, string $role = 'owner'): array
    {
        $tenant = Tenant::create(['issuer' => 'honga-yetu', 'external_id' => (string) Str::ulid(), 'name' => $name]);
        $user ??= User::create(['issuer' => 'honga-yetu', 'subject' => (string) random_int(900001, 999999999), 'name' => $name.' Person', 'email' => strtolower($name).'@example.test',
            'two_factor_secret' => app(Google2FA::class)->generateSecretKey(32), 'two_factor_confirmed_at' => now(), 'two_factor_version' => 1]);
        Membership::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'is_owner' => $role === 'owner']);
        app(PermissionCatalog::class)->provision($tenant);
        app(TenantContext::class)->run($tenant->id, fn () => $user->assignRole(Role::where('tenant_id', $tenant->id)->where('name', $role)->firstOrFail()));

        return [$tenant, $user];
    }

    protected function signIn(User $user, ?Tenant $tenant = null, bool $mfa = true): ExternalSession
    {
        $this->actingAs($user);
        $this->withCredentials();
        $this->app['session']->start();
        $this->app['session']->migrate(true);
        $this->withSession(['tenant_id' => $tenant?->id, 'mfa_user_id' => $mfa ? $user->id : null, 'mfa_version' => $mfa ? $user->two_factor_version : null, 'mfa_verified_at' => $mfa ? time() : null]);
        $session = ExternalSession::create(['user_id' => $user->id, 'session_hash' => hash('sha256', session()->getId()), 'access_token' => 'fictional-browser-token-'.$user->id, 'expires_at' => now()->addHour()]);
        $this->withSession(['identity_session' => $session->id]);
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->fakeHttp(['https://central.example.test/api/v1/auth/validate' => Http::response(['valid' => true, 'user' => ['id' => $user->subject, 'nome' => $user->name, 'email' => $user->email]])]);

        return $session;
    }

    /** @return array{BusinessAccount, ChannelAccount} */
    protected function channel(Tenant $tenant, string $name = 'Private Channel'): array
    {
        return app(TenantContext::class)->run($tenant->id, function () use ($name): array {
            $account = BusinessAccount::create(['name' => 'Business '.$name, 'external_id' => (string) random_int(1000000, 9999999), 'environment' => 'test']);
            $channel = ChannelAccount::create(['business_account_id' => $account->id, 'name' => $name, 'external_phone_id' => (string) random_int(10000000, 99999999), 'phone_e164' => '+15550000002']);

            return [$account, $channel];
        });
    }
}
