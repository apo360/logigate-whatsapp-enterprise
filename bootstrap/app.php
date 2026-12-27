<?php

use App\Domain\Identity\CentralUnavailable;
use App\Domain\Identity\IdentityRejected;
use App\Http\Middleware\RequireSecondFactor;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SensitiveResponseHeaders;
use App\Http\Middleware\ValidateCentralSession;
use App\Support\ErpErrorResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SensitiveResponseHeaders::class]);
        $middleware->validateCsrfTokens(except: ['auth/central/webhook', 'webhooks/meta/*']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('tenants.index'));
        $middleware->alias(['central.session' => ValidateCentralSession::class, 'mfa' => RequireSecondFactor::class, 'tenant' => ResolveTenant::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(fn (Throwable $error, Request $request) => ErpErrorResponse::render($error, $request));
        $exceptions->dontFlash(['code', 'otp', 'token', 'access_token', 'app_secret', 'client_secret', 'code_verifier', 'mfa_secret', 'mfa_pending_secret', 'parameters', 'recipient', 'body', 'components', 'idempotency_key', 'draft', 'note', 'name', 'phone', 'subject', 'title', 'secret', 'definition']);
        $exceptions->render(fn (IdentityRejected $error, Request $request) => $request->expectsJson()
            ? response()->json(['error' => 'identity_rejected'], 401)
            : response()->view('auth.identity-error', ['message' => $error->getMessage()], 401));
        $exceptions->render(fn (CentralUnavailable $error, Request $request) => $request->expectsJson()
            ? response()->json(['error' => 'central_unavailable'], 503)
            : response()->view('auth.identity-error', ['message' => $error->getMessage()], 503));
    })->create();
