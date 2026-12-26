<?php

namespace App\Http\Controllers\Auth;

use App\Application\Identity\BrowserIdentity;
use App\Domain\Identity\CentralIdentityProvider;
use App\Models\ExternalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CentralLoginController
{
    public function redirect(Request $request, CentralIdentityProvider $provider): RedirectResponse
    {
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $url = $provider->authorizationUrl($state, $verifier);
        $request->session()->put('oauth_pending', ['state' => $state, 'verifier' => $verifier, 'expires_at' => now()->addMinutes(5)->getTimestamp()]);

        return redirect()->away($url);
    }

    public function callback(Request $request, CentralIdentityProvider $provider, BrowserIdentity $identity): RedirectResponse
    {
        $pending = $request->session()->pull('oauth_pending');
        // Persistir o consumo antes de qualquer erro ou chamada de rede.
        $request->session()->save();
        $state = $request->query('state');
        $code = $request->query('code');
        abort_unless(is_array($pending) && ($pending['expires_at'] ?? 0) > time() && is_string($state)
            && hash_equals($pending['state'], $state) && is_string($code) && $code !== '' && strlen($code) <= 1024, 403);
        $identity->login($request, $provider->exchange($code, $pending['verifier']));

        return redirect()->route('mfa.show');
    }

    public function logout(Request $request, BrowserIdentity $identity, CentralIdentityProvider $provider): RedirectResponse
    {
        $id = $request->session()->get('identity_session');
        $session = is_string($id) ? ExternalSession::find($id) : null;
        try {
            if ($session && $session->user_id === (int) $request->user()->getAuthIdentifier()) {
                $provider->revoke($session->access_token);
            }
        } catch (\Throwable) {
            // A indisponibilidade remota nunca impede o logout local.
        } finally {
            $identity->logout($request);
        }

        return redirect()->route('login');
    }
}
