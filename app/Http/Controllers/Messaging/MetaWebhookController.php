<?php

namespace App\Http\Controllers\Messaging;

use App\Application\Inbox\InboundMessages;
use App\Models\MetaInboxEvent;
use App\Models\ProviderApplication;
use App\Support\SimulationOnly;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class MetaWebhookController
{
    public function verify(Request $request, string $application): Response
    {
        SimulationOnly::ensure();
        $app = ProviderApplication::where('public_id', $application)->firstOrFail();
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');
        abort_unless($request->query('hub_mode') === 'subscribe' && is_string($token) && hash_equals($app->verify_token, $token) && is_string($challenge) && preg_match('/^[0-9]{1,128}$/D', $challenge), 403);

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, string $application): Response
    {
        SimulationOnly::ensure();
        $app = ProviderApplication::where('public_id', $application)->firstOrFail();
        $raw = $request->getContent();
        abort_if(strlen($raw) > 262144, 413);
        $signature = $request->header('X-Hub-Signature-256', '');
        abort_unless(preg_match('/^sha256=[a-f0-9]{64}$/D', $signature) && hash_equals('sha256='.hash_hmac('sha256', $raw, $app->app_secret), $signature), 403);
        try {
            $body = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            abort(422, 'invalid_json');
        }
        abort_unless(is_array($body) && ($body['object'] ?? null) === 'whatsapp_business_account' && is_array($body['entry'] ?? null) && count($body['entry']) <= 100, 422, 'invalid_envelope');
        $events = [];
        $inbound = [];
        foreach ($body['entry'] as $entry) {
            abort_unless(is_array($entry) && $this->numericId($entry['id'] ?? null) && is_array($entry['changes'] ?? null) && count($entry['changes']) <= 100, 422, 'invalid_entry');
            foreach ($entry['changes'] as $change) {
                abort_unless(is_array($change), 422, 'invalid_change');
                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }
                $value = $change['value'] ?? null;
                abort_unless(is_array($value), 422, 'invalid_value');
                if (isset($value['messages']) && is_array($value['messages'])) {
                    abort_if(count($value['messages']) > 100, 422, 'too_many_inbound_messages');
                    $incomingPhone = $value['metadata']['phone_number_id'] ?? null;
                    if ($this->numericId($incomingPhone)) {
                        foreach ($value['messages'] as $message) {
                            if (is_array($message)) {
                                $inbound[] = app(InboundMessages::class)->prepare((string) $entry['id'], (string) $incomingPhone, $message);
                            }
                        }
                    }
                    abort_if(count($inbound) > 100, 422, 'too_many_inbound_messages');
                }
                if (! array_key_exists('statuses', $value)) {
                    continue;
                }
                $phone = $value['metadata']['phone_number_id'] ?? null;
                abort_unless($this->numericId($phone) && is_array($value['statuses']) && count($value['statuses']) <= 200, 422, 'invalid_statuses');
                foreach ($value['statuses'] as $status) {
                    abort_unless(is_array($status) && is_string($status['id'] ?? null) && strlen($status['id']) >= 1 && strlen($status['id']) <= 512 && in_array($status['status'] ?? null, ['sent', 'delivered', 'read', 'failed'], true) && $this->numericId($status['timestamp'] ?? null) && strlen((string) $status['timestamp']) <= 12, 422, 'invalid_status');
                    $error = $status['errors'][0]['code'] ?? null;
                    $events[] = ['waba' => (string) $entry['id'], 'phone' => (string) $phone, 'wamid' => $status['id'], 'status' => $status['status'], 'timestamp' => (int) $status['timestamp'], 'error' => is_int($error) ? (string) $error : null];
                    abort_if(count($events) > 200, 422, 'too_many_events');
                }
            }
        }
        try {
            DB::transaction(function () use ($events, $app, $inbound): void {
                foreach ($inbound as $message) {
                    app(InboundMessages::class)->store($app->id, $message);
                }
                foreach ($events as $event) {
                    MetaInboxEvent::firstOrCreate(['provider_application_id' => $app->id, 'event_hash' => hash('sha256', json_encode($event, JSON_THROW_ON_ERROR))], ['event' => $event, 'provider_id_hash' => hash('sha256', $event['wamid']), 'state' => 'received']);
                }
            });
        } catch (QueryException) {
            return response('retry', 503)->header('Retry-After', '10');
        }

        // ACK apenas depois do inbox durável. Processamento é independente/repetível.
        return response('EVENT_RECEIVED', 200);
    }

    private function numericId(mixed $id): bool
    {
        return (is_string($id) || is_int($id)) && preg_match('/^[0-9]{1,64}$/D', (string) $id) === 1;
    }
}
