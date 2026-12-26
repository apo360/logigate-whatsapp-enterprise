<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $context->set(null);
        try {
            $id = filter_var($request->session()->get('tenant_id'), FILTER_VALIDATE_INT);
            if (! $id) {
                return redirect()->route('tenants.index');
            }
            abort_unless(Tenant::whereKey($id)->where('is_active', true)->exists()
                && Membership::where('tenant_id', $id)->where('user_id', $request->user()->getAuthIdentifier())->where('is_active', true)->exists(), 403);
            $context->set($id);

            return $next($request);
        } finally {
            $context->set(null);
        }
    }
}
