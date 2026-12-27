<?php

namespace App\Application\Erp;

use App\Models\ErpCredential;
use App\Models\ErpIntegration;
use App\Models\ErpStatusEvent;
use App\Models\ErpSubmission;
use App\Support\ErpEndpoint;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class PublishStatusEvents
{
    public function publish(int $limit = 100): int
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503, 'committed_events_required');
        $count = 0;
        $rows = ErpStatusEvent::withoutGlobalScopes()->where(fn ($q) => $q->where('state', 'pending')->orWhere(fn ($q) => $q->where('state', 'publishing')->where('lease_until', '<', now())))->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))->orderBy('id')->limit(min(100, max(1, $limit)))->get(['id', 'tenant_id']);
        foreach ($rows as $row) {
            app(TenantContext::class)->run($row->tenant_id, function () use ($row, &$count): void {
                $lease = (string) Str::uuid();
                $event = DB::transaction(function () use ($row, $lease): ?ErpStatusEvent {
                    $e = ErpStatusEvent::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if ($e->state === 'published' || $e->state === 'failed' || ($e->state === 'publishing' && $e->lease_until?->isFuture())) {
                        return null;
                    }$e->update(['state' => 'publishing', 'lease_token' => $lease, 'lease_until' => now()->addMinute(), 'deliveries' => $e->deliveries + 1]);

                    return $e;
                });
                if (! $event) {
                    return;
                }
                $s = ErpSubmission::findOrFail($event->erp_submission_id);
                $i = ErpIntegration::findOrFail($s->erp_integration_id);
                $c = ErpCredential::findOrFail($s->erp_credential_id);
                $raw = json_encode($event->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $time = (string) time();
                try {
                    $response = Http::withHeaders(['X-WAE-Integration' => $i->public_id, 'X-WAE-Event-Id' => $event->event_id, 'X-WAE-Timestamp' => $time, 'X-WAE-Key-Version' => (string) $c->version, 'X-WAE-Signature' => 'sha256='.hash_hmac('sha256', 'status.'.$time.'.'.$event->event_id.'.'.$raw, $c->shared_secret)])->withBody($raw, 'application/json')->connectTimeout(3)->timeout(10)->withoutRedirecting()->post(ErpEndpoint::url($i->base_url, '/api/enterprise/v1/status-events'));
                    $ok = $response->successful();
                    $retry = ! $ok && ($response->serverError() || $response->status() === 429);
                } catch (\Throwable) {
                    $ok = false;
                    $retry = true;
                }
                $state = $ok ? 'published' : ($retry && $event->deliveries < 10 ? 'pending' : 'failed');
                ErpStatusEvent::whereKey($event->id)->where('lease_token', $lease)->update(['state' => $state, 'lease_until' => null, 'next_attempt_at' => $state === 'pending' ? now()->addSeconds(min(3600, 2 ** min(11, $event->deliveries))) : null, 'error_code' => $ok ? null : 'callback_unavailable']);
                $count += (int) $ok;
            });
        }

        return $count;
    }
}
