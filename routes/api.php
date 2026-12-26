<?php

use App\Http\Controllers\Api\V1\SystemStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/status', SystemStatusController::class)->name('api.v1.status');
