<?php

namespace App\Http\Controllers\Auth;

use App\Models\AuditEvent;
use App\Models\ExternalSession;
use App\Models\Membership;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CentralWebhookController
{
    public function __invoke(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        if (strlen($raw) > 65536) {
            return response()->json(['error' => 'payload_too_large'], 413);
        }
        $secret = config('central.webhook_secret');
        $signature = $request->header('X-Honga-Signature');
        if (! is_string($secret) || $secret === '' || ! is_string($signature) || ! preg_match('/^[a-f0-9]{64}$/D', $signature)
            || ! hash_equals(hash_hmac('sha256', $raw, $secret), $signature)) {
            return response()->json(['error' => 'invalid_signature'], 403);
        }
        try {
            $payload = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return response()->json(['error' => 'invalid_json'], 400);
        }
        if (! is_array($payload) || ! is_string($payload['event_id'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $payload['event_id'])) {
            return response()->json(['error' => 'invalid_event'], 422);
        }
        $header = $request->header('X-Honga-Event');
        // Os avisos de logout antigos usam tipo no cabeçalho e sessão no corpo.
        $event = $payload['event'] ?? ($header === 'user.logout' && isset($payload['client_session_id']) ? 'user.logout' : 'unsupported');
        if (! is_string($event) || strlen($event) > 80 || ($header !== null && $header !== $event && $event !== 'unsupported')) {
            return response()->json(['error' => 'invalid_event_type'], 422);
        }
        $supported = in_array($event, ['user.deleted', 'session.revoked', 'user.logout'], true);
        if ($supported && ((! is_int($payload['honga_user_id'] ?? null) && ! is_string($payload['honga_user_id'] ?? null))
            || ! preg_match('/^[1-9][0-9]{0,19}$/D', (string) $payload['honga_user_id']))) {
            return response()->json(['error' => 'invalid_subject'], 422);
        }
        if ($event === 'user.logout' && (! is_string($payload['client_session_id'] ?? null) || strlen($payload['client_session_id']) > 100)) {
            return response()->json(['error' => 'invalid_session'], 422);
        }
        try {
            $result = DB::transaction(function () use ($payload, $raw, $event, $supported): string {
                $issuer = (string) config('central.issuer');
                $hash = hash('sha256', $raw);
                $inserted = DB::table('identity_webhook_events')->insertOrIgnore(['issuer' => $issuer, 'event_id' => $payload['event_id'], 'event' => $event, 'body_hash' => $hash, 'outcome' => $supported ? 'processed' : 'ignored', 'processed_at' => now()]);
                if (! $inserted) {
                    $previous = DB::table('identity_webhook_events')->where('issuer', $issuer)->where('event_id', $payload['event_id'])->lockForUpdate()->first();

                    return $previous && hash_equals($previous->body_hash, $hash) && $previous->event === $event ? 'duplicate' : 'conflict';
                }
                if (! $supported) {
                    return 'ignored';
                }
                $user = User::where('issuer', $issuer)->where('subject', (string) $payload['honga_user_id'])->lockForUpdate()->first();
                if (! $user) {
                    DB::table('identity_webhook_events')->where('issuer', $issuer)->where('event_id', $payload['event_id'])->update(['outcome' => 'ignored']);

                    return 'ignored';
                }
                $sessions = ExternalSession::where('user_id', $user->id)->whereNull('revoked_at');
                if ($event === 'user.logout') {
                    $sessions->whereKey($payload['client_session_id']);
                }
                $sessions->update(['revoked_at' => now()]);
                if ($event === 'user.deleted') {
                    $user->update(['is_active' => false]);
                }
                foreach (Membership::where('user_id', $user->id)->pluck('tenant_id') as $tenantId) {
                    app(TenantContext::class)->run((int) $tenantId, fn () => AuditEvent::create(['actor_id' => null, 'event' => 'central.'.$event, 'subject_type' => 'user', 'subject_id' => $user->id, 'metadata' => ['event_id' => $payload['event_id']], 'created_at' => now()]));
                }

                return 'processed';
            });
        } catch (\Throwable) {
            return response()->json(['error' => 'temporarily_unavailable'], 503)->header('Retry-After', '10');
        }

        return $result === 'conflict' ? response()->json(['error' => 'event_conflict'], 409) : response()->json(['status' => $result], 202);
    }
}
