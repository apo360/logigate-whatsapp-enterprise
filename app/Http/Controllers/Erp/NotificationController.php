<?php

namespace App\Http\Controllers\Erp;

use App\Application\Erp\AcceptNotification;
use App\Application\Erp\StatusEvents;
use App\Models\ErpSubmission;
use App\Models\OutboundMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class NotificationController
{
    public function store(Request $request, AcceptNotification $accept): JsonResponse
    {
        $message = $accept->handle($request->attributes->get('erp.integration'), $request->attributes->get('erp.credential'), $request->header('Idempotency-Key', ''), $request->json()->all());

        return response()->json(['correlation_id' => $request->attributes->get('erp.correlation_id'), ...app(StatusEvents::class)->snapshot($message->refresh())], 202)->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, string $message): JsonResponse
    {
        $credential = $request->attributes->get('erp.credential');
        abort_unless(in_array('notifications.read', $credential->scopes, true), 403, 'scope_denied');
        $record = OutboundMessage::where('public_id', $message)->firstOrFail();
        abort_unless(ErpSubmission::where('erp_integration_id', $request->attributes->get('erp.integration')->id)->where('outbound_message_id', $record->id)->exists(), 404);

        return response()->json(['correlation_id' => $request->attributes->get('erp.correlation_id'), ...app(StatusEvents::class)->snapshot($record)])->header('Cache-Control', 'no-store');
    }
}
