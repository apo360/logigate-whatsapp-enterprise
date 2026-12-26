<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSecondFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user->two_factor_confirmed_at || $request->session()->get('mfa_user_id') !== (int) $user->getAuthIdentifier()
            || $request->session()->get('mfa_version') !== $user->two_factor_version || $request->session()->get('mfa_verified_at', 0) < time() - 28800) {
            return $request->expectsJson() ? response()->json(['error' => 'mfa_required'], 403) : redirect()->route('mfa.show');
        }

        return $next($request);
    }
}
