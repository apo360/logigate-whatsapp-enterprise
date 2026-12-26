<?php

namespace App\Application\Identity;

use App\Domain\Identity\CentralIdentityProvider;
use App\Domain\Identity\CentralLogin;
use App\Models\ExternalSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class BrowserIdentity
{
    public function login(Request $request, CentralLogin $login): void
    {
        $user = User::firstOrCreate(['issuer' => config('central.issuer'), 'subject' => $login->account->subject], ['name' => $login->account->name, 'email' => $login->account->email]);
        abort_unless($user->is_active, 403);
        $user->update(['name' => $login->account->name, 'email' => $login->account->email]);
        Auth::login($user);
        $request->session()->regenerate(true);
        $request->session()->forget(['tenant_id', 'mfa_user_id', 'mfa_version', 'mfa_verified_at', 'mfa_pending_secret']);
        $session = ExternalSession::create([
            'user_id' => $user->id, 'session_hash' => hash('sha256', $request->session()->getId()), 'access_token' => $login->token(),
            'central_session_id' => $login->centralSessionId, 'expires_at' => now()->addSeconds($login->expiresIn),
        ]);
        $request->session()->put('identity_session', $session->id);
        if ($login->centralSessionId !== null) {
            try {
                app(CentralIdentityProvider::class)->registerSession($login->token(), $login->centralSessionId, $session->id);
            } catch (\Throwable $error) {
                $this->logout($request);
                throw $error;
            }
        }
    }

    public function rotate(Request $request): void
    {
        $id = $request->session()->get('identity_session');
        $request->session()->regenerate(true);
        ExternalSession::whereKey($id)->where('user_id', $request->user()->getAuthIdentifier())
            ->update(['session_hash' => hash('sha256', $request->session()->getId())]);
    }

    public function logout(Request $request): void
    {
        $id = $request->session()->get('identity_session');
        $session = is_string($id) ? ExternalSession::whereKey($id)->where('user_id', Auth::id())->first() : null;
        if ($session) {
            $session->update(['revoked_at' => now()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
