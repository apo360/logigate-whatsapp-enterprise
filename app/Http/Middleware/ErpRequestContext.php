<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class ErpRequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->header('X-Correlation-Id');
        $id = is_string($incoming) && Validator::make(['id' => $incoming], ['id' => 'uuid'])->passes() ? $incoming : (string) Str::uuid();
        $request->attributes->set('erp.correlation_id', $id);
        $response = $next($request);
        $response->headers->set('X-Correlation-Id', $id);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
