<?php

use App\Http\Controllers\Api\V1\SystemStatusController;
use App\Http\Controllers\Erp\NotificationController;
use App\Http\Middleware\AuthenticateErp;
use App\Http\Middleware\ErpRequestContext;
use Illuminate\Support\Facades\Route;

Route::get('/v1/status', SystemStatusController::class)->name('api.v1.status');

Route::prefix('erp/v1')->middleware([ErpRequestContext::class, AuthenticateErp::class, 'throttle:60,1'])->group(function (): void {
    Route::post('/notifications', [NotificationController::class, 'store']);
    Route::get('/notifications/{message}', [NotificationController::class, 'show']);
});
