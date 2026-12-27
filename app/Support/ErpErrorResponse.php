<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ErpErrorResponse
{
    public static function render(\Throwable $error, Request $request): ?JsonResponse
    {
        if (! $request->is('api/erp/v1/*')) {
            return null;
        }
        $status = $error instanceof ValidationException ? 422 : ($error instanceof HttpExceptionInterface ? $error->getStatusCode() : 500);
        $code = match ($status) {
            401 => 'invalid_client',403 => 'forbidden',404 => 'not_found',409 => 'conflict',413 => 'payload_too_large',422 => 'invalid_request',429 => 'rate_limited',503 => 'unavailable',default => 'internal_error'
        };
        if ($error instanceof HttpExceptionInterface && preg_match('/^[a-z][a-z0-9_]{1,63}$/D', $error->getMessage())) {
            $code = $error->getMessage();
        }
        $id = $request->attributes->get('erp.correlation_id') ?: (string) Str::uuid();
        $retryable = in_array($status, [429, 503], true) && ! in_array($code, ['erp_disabled', 'meta_simulation_only', 'meta_requires_isolated_memory_database'], true);

        return response()->json(['code' => $code, 'message' => $status >= 500 ? 'Integração indisponível.' : 'Pedido de integração recusado.', 'correlation_id' => $id, 'retryable' => $retryable], $status, $error instanceof HttpExceptionInterface ? $error->getHeaders() : [])->header('X-Correlation-Id', $id)->header('Cache-Control', 'no-store, private');
    }
}
