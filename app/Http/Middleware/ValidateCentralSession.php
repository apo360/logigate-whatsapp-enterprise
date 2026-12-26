<?php

namespace App\Http\Middleware;

use App\Application\Identity\BrowserIdentity;
use App\Domain\Identity\CentralIdentityProvider;
use App\Domain\Identity\CentralUnavailable;
use App\Domain\Identity\IdentityRejected;
use App\Models\ExternalSession;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateCentralSession
{
    public function __construct(private readonly CentralIdentityProvider $provider) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = User::find($request->user()->getAuthIdentifier());
            $id = $request->session()->get('identity_session');
            $session = is_string($id) ? ExternalSession::find($id) : null;
            if (! $user || ! $user->is_active || ! $session || $session->user_id !== $user->id || $session->revoked_at || ! $session->expires_at->isFuture()
                || ! hash_equals($session->session_hash, hash('sha256', $request->session()->getId())) || $user->issuer !== config('central.issuer')) {
                throw new IdentityRejected;
            }
            $remote = $this->provider->validate($session->access_token);
            if ($remote->subject !== $user->subject) {
                throw new IdentityRejected;
            }
        } catch (CentralUnavailable $error) {
            throw $error;
        } catch (\Throwable) {
            app(BrowserIdentity::class)->logout($request);
            throw new IdentityRejected;
        }

        return $next($request);
    }
}
