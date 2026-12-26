<?php

namespace App\Http\Controllers\Api\V1;

use App\Application\System\Queries\GetSystemStatus;
use Illuminate\Http\JsonResponse;

final class SystemStatusController
{
    public function __invoke(GetSystemStatus $query): JsonResponse
    {
        return response()->json(['status' => 'ok', ...$query->execute()->toArray()]);
    }
}
