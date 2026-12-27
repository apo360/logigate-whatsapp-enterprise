<?php

namespace App\Application\Inbox;

use App\Application\Automation\Flows;
use App\Application\Crm\Consents;
use App\Models\ChannelAccount;
use App\Models\ChannelConnection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Department;
use App\Models\InboundDelivery;
use App\Models\MessageAttachment;
use App\Models\WorkspaceChange;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class InboundMessages
{
    /** @param array<string,mixed> $message
     * @return array<string,mixed> */
    public function prepare(string $waba, string $phone, array $message): array
    {
        $id = $message['id'] ?? null;
        $valid = is_string($id) && strlen($id) > 0 && strlen($id) <= 512 && is_string($message['from'] ?? null) && preg_match('/^[1-9][0-9]{7,14}$/D', $message['from']) && preg_match('/^[0-9]{1,12}$/D', (string) ($message['timestamp'] ?? ''));
        $hash = hash('sha256', json_encode($message, JSON_THROW_ON_ERROR));
        if (! $valid) {
            return ['provider_id_hash' => $hash, 'fingerprint' => $hash, 'payload' => null, 'state' => 'quarantined', 'reason' => 'invalid_inbound'];
        }
        $kind = $message['type'] ?? 'unsupported';
        $body = null;
        $media = null;
        if ($kind === 'text') {
            $body = $message['text']['body'] ?? null;
            if (! is_string($body) || strlen($body) > 16384) {
                $kind = 'unsupported';
                $body = null;
            }
        } elseif (in_array($kind, ['image', 'document', 'audio', 'video', 'sticker'], true)) {
            $m = $message[$kind] ?? [];
            if (is_string($m['id'] ?? null) && preg_match('/^[0-9]{1,64}$/D', $m['id']) && is_string($m['mime_type'] ?? null) && strlen($m['mime_type']) <= 128) {
                $digest = $m['sha256'] ?? null;
                if ($digest !== null) {
                    if (is_string($digest) && preg_match('/^[a-f0-9]{64}$/Di', $digest)) {
                        $digest = strtolower($digest);
                    } elseif (is_string($digest) && ($decoded = base64_decode($digest, true)) !== false && strlen($decoded) === 32) {
                        $digest = bin2hex($decoded);
                    } else {
                        return ['provider_id_hash' => hash('sha256', $id), 'fingerprint' => $hash, 'payload' => null, 'state' => 'quarantined', 'reason' => 'invalid_media_hash'];
                    }
                }
                $media = ['id' => $m['id'], 'mime' => $m['mime_type'], 'sha256' => $digest, 'filename' => is_string($m['filename'] ?? null) ? mb_substr(basename($m['filename']), 0, 150) : null];
                $body = is_string($m['caption'] ?? null) ? mb_substr($m['caption'], 0, 4096) : null;
            } else {
                $kind = 'unsupported';
            }
        } else {
            $kind = 'unsupported';
        }
        $payload = ['waba' => $waba, 'phone' => $phone, 'id' => $id, 'from' => $message['from'], 'timestamp' => (int) $message['timestamp'], 'kind' => $kind, 'body' => $body, 'media' => $media];

        return ['provider_id_hash' => hash('sha256', $id), 'fingerprint' => hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR)), 'payload' => $payload, 'state' => 'received', 'reason' => null];
    }

    /** @param array<string,mixed> $data */
    public function store(int $application, array $data): void
    {
        $existing = InboundDelivery::where('provider_application_id', $application)->where('provider_id_hash', $data['provider_id_hash'])->first();
        if ($existing) {
            abort_unless(hash_equals($existing->fingerprint, $data['fingerprint']), 409, 'inbound_conflict');

            return;
        }
        InboundDelivery::create(['provider_application_id' => $application, ...$data]);
    }

    public function pending(int $limit = 100): int
    {
        SimulationOnly::ensure();
        $count = 0;
        foreach (InboundDelivery::whereIn('state', ['received', 'waiting'])->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))->orderBy('next_attempt_at')->orderBy('id')->limit(min(100, max(1, $limit)))->pluck('id') as $id) {
            $count += (int) $this->process($id);
        }

        return $count;
    }

    public function process(int $id): bool
    {
        SimulationOnly::ensure();
        $event = InboundDelivery::findOrFail($id);
        if (! in_array($event->state, ['received', 'waiting'], true) || ! $event->payload) {
            return false;
        }$d = $event->payload;
        $connections = ChannelConnection::withoutGlobalScopes()->where('provider_application_id', $event->provider_application_id)->where('waba_id', $d['waba'])->where('phone_id', $d['phone'])->get()->unique('channel_account_id');
        if ($connections->count() !== 1) {
            InboundDelivery::whereKey($id)->whereIn('state', ['received', 'waiting'])->update(['state' => $connections->count() > 1 ? 'quarantined' : 'waiting', 'reason' => 'connection_not_unique', 'next_attempt_at' => now()->addSeconds(30)]);

            return false;
        }
        $connection = $connections->first();

        return app(TenantContext::class)->run($connection->tenant_id, function () use ($event, $connection, $d): bool {
            return DB::transaction(function () use ($event, $connection, $d): bool {
                ChannelAccount::whereKey($connection->channel_account_id)->lockForUpdate()->firstOrFail();
                $event = InboundDelivery::whereKey($event->id)->lockForUpdate()->firstOrFail();
                if ($event->state === 'processed') {
                    return false;
                }
                $contact = Contact::firstOrCreate(['phone_hash' => hash_hmac('sha256', $d['from'], (string) config('app.key'))], ['phone' => $d['from'], 'name' => 'Contacto WhatsApp', 'tags' => [], 'suppressed' => false]);
                $c = Conversation::firstOrCreate(['channel_account_id' => $connection->channel_account_id, 'contact_id' => $contact->id], ['state' => 'open', 'version' => 1]);
                $time = Carbon::createFromTimestamp(min((int) $d['timestamp'], now()->timestamp), 'UTC');
                $newer = ! $c->last_inbound_at || $time->gt($c->last_inbound_at);
                if ($newer) {
                    $reopened = $c->state === 'closed';
                    if ($c->department_id) {
                        $department = Department::findOrFail($c->department_id);
                        $c->response_due_at = ($c->waiting_since ?? $time)->copy()->addSeconds($department->first_response_seconds);
                        if ($reopened) {
                            $c->resolution_due_at = $time->copy()->addSeconds($department->resolution_seconds);
                            $c->escalated_at = null;
                        }
                    }
                    $c->update(['last_inbound_at' => $time, 'state' => 'open', 'closed_at' => null, 'waiting_since' => $c->waiting_since ?? $time, 'first_response_at' => null, 'version' => $c->version + 1]);
                }
                $m = ConversationMessage::create(['conversation_id' => $c->id, 'inbound_delivery_id' => $event->id, 'direction' => 'inbound', 'kind' => $d['kind'], 'body' => $d['body'], 'provider_id' => $d['id'], 'occurred_at' => $time]);
                if ($d['media']) {
                    MessageAttachment::create(['conversation_message_id' => $m->id, 'channel_connection_id' => $connection->id, 'media_id' => $d['media']['id'], 'mime' => $d['media']['mime'], 'filename' => $d['media']['filename'], 'expected_hash' => $d['media']['sha256'], 'state' => 'pending', 'bytes' => 0]);
                }
                if ($d['kind'] === 'text' && is_string($d['body']) && preg_match('/^\s*(STOP|PARAR|PARE|SAIR|CANCELAR)\s*$/iu', $d['body'])) {
                    $contact->update(['suppressed' => true]);
                    app(Consents::class)->append($contact, $c->channel_account_id, 'marketing', 'revoked', 'inbound:'.$m->public_id);
                }
                app(Flows::class)->trigger('inbound', $contact, $c, $m->public_id);
                $event->update(['tenant_id' => $connection->tenant_id, 'state' => 'processed', 'payload' => null, 'reason' => null]);
                WorkspaceChange::create(['channel_account_id' => $c->channel_account_id, 'conversation_id' => $c->id, 'kind' => 'message.received']);

                return true;
            });
        });
    }
}
