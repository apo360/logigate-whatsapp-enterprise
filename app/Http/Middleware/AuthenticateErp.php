<?php

namespace App\Http\Middleware;

use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateErp
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $context->set(null);
        try {
            SimulationOnly::ensure();
            abort_unless(config('erp.enabled'), 503, 'erp_disabled');
            abort_if(strlen($request->getContent()) > 16384, 413);
            $token = $request->bearerToken();
            abort_unless(is_string($token) && preg_match('/^[A-Za-z0-9_\-]{32,128}$/D', $token), 401, 'invalid_client');
            $credential = ErpCredential::withoutGlobalScopes()->where('token_hash', hash('sha256', $token))->first();
            abort_unless($credential && ! $credential->revoked_at && (! $credential->expires_at || $credential->expires_at->isFuture()), 401, 'invalid_client');
            $integration = ErpIntegration::withoutGlobalScopes()->findOrFail($credential->erp_integration_id);
            abort_unless($integration->is_active && Tenant::whereKey($integration->tenant_id)->where('is_active', true)->exists(), 403, 'integration_disabled');
            $context->set($integration->tenant_id);
            $actor = User::find($integration->actor_id);
            abort_unless($actor !== null && $context->permits($actor, 'messages.view'), 403, 'actor_denied');
            $request->attributes->set('erp.integration', $integration);
            $request->attributes->set('erp.credential', $credential);

            return $next($request);
        } finally {
            $context->set(null);
        }
    }
}
