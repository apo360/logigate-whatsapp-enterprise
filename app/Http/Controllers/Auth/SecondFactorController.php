<?php

namespace App\Http\Controllers\Auth;

use App\Application\Identity\VerifySecondFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use PragmaRX\Google2FA\Google2FA;

final class SecondFactorController
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $secret = null;
        if (! $user->two_factor_confirmed_at) {
            if (! $request->session()->has('mfa_pending_secret')) {
                $request->session()->put('mfa_pending_secret', Crypt::encryptString(app(Google2FA::class)->generateSecretKey(32)));
            }
            $secret = Crypt::decryptString($request->session()->get('mfa_pending_secret'));
        }

        return response()->view('auth.second-factor', compact('secret'))->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function verify(Request $request, VerifySecondFactor $factor): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{6}$/D']]);
        $pending = $request->session()->get('mfa_pending_secret');
        $secret = is_string($pending) ? Crypt::decryptString($pending) : null;
        abort_unless($factor->confirm($request->user(), $validated['code'], $secret), 422, 'Código inválido ou já utilizado.');
        $request->session()->forget('mfa_pending_secret');
        $request->session()->put(['mfa_user_id' => (int) $request->user()->getAuthIdentifier(), 'mfa_version' => $request->user()->two_factor_version, 'mfa_verified_at' => time()]);

        return redirect()->route('tenants.index');
    }
}
