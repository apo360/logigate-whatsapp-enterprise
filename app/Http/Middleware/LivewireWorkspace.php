<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Symfony\Component\HttpFoundation\Response;

/** Bind context around the whole update, not the synthetic persistent-middleware request. */
final class LivewireWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        app(TenantContext::class)->set(null);
        if (! $request->session()->has('tenant_id')) {
            return $next($request);
        }

        return (new Pipeline(app()))->send($request)->through([Authenticate::class, ValidateCentralSession::class, RequireSecondFactor::class, ResolveTenant::class])->then($next);
    }
}
