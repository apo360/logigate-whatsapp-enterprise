<?php

namespace App\Application\Automation;

use App\Models\AutomationConnector;
use App\Models\AutomationStep;
use App\Models\AutomationWebhook;
use App\Models\User;
use App\Support\ErpEndpoint;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class Webhooks
{
    public function connector(User $actor, string $name, string $url, #[\SensitiveParameter] string $secret): AutomationConnector
    {
        abort_unless(app(TenantContext::class)->permits($actor, 'automations.manage') && strlen($secret) >= 32 && strlen($secret) <= 256 && strlen($name) > 0 && strlen($name) <= 100, 403);
        $base = ErpEndpoint::url($url, '');
        abort_unless(in_array(parse_url($base, PHP_URL_HOST), config('operations.webhook_hosts', []), true), 422, 'destination_not_approved');

        return AutomationConnector::create(['name' => $name, 'base_url' => $base, 'secret' => $secret, 'is_active' => true]);
    }

    public function publish(int $limit = 100): int
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503);
        $count = 0;
        foreach (AutomationWebhook::withoutGlobalScopes()->where(fn ($q) => $q->where('state', 'pending')->orWhere(fn ($q) => $q->where('state', 'publishing')->where('lease_until', '<', now())))->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))->orderBy('id')->limit(min(100, max(1, $limit)))->get(['id', 'tenant_id']) as $candidate) {
            app(TenantContext::class)->run($candidate->tenant_id, function () use ($candidate, &$count): void {
                $lease = (string) Str::uuid();
                $w = DB::transaction(function () use ($candidate, $lease): ?AutomationWebhook {
                    $w = AutomationWebhook::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                    if (! in_array($w->state, ['pending', 'publishing'], true) || ($w->state === 'publishing' && $w->lease_until?->isFuture())) {
                        return null;
                    }$w->update(['state' => 'publishing', 'lease_token' => $lease, 'lease_until' => now()->addMinute(), 'attempts' => $w->attempts + 1]);

                    return $w;
                });
                if (! $w) {
                    return;
                }$step = AutomationStep::findOrFail($w->automation_step_id);
                if (! app(RunFlows::class)->replyAllowed($step)) {
                    AutomationWebhook::whereKey($w->id)->where('lease_token', $lease)->update(['state' => 'cancelled', 'lease_until' => null]);

                    return;
                }
                $connector = AutomationConnector::findOrFail($w->automation_connector_id);
                $raw = json_encode($w->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $time = (string) time();
                try {
                    abort_unless($connector->is_active && in_array(parse_url($connector->base_url, PHP_URL_HOST), config('operations.webhook_hosts', []), true), 422);
                    $response = Http::withHeaders(['X-Logigate-Event' => $w->event_id, 'X-Logigate-Timestamp' => $time, 'X-Logigate-Signature' => 'sha256='.hash_hmac('sha256', $time.'.'.$w->event_id.'.'.$raw, $connector->secret)])->withBody($raw, 'application/json')->connectTimeout(3)->timeout(10)->withoutRedirecting()->post(ErpEndpoint::url($connector->base_url, '/logigate/events'));
                    $ok = $response->successful();
                    $retry = $response->serverError() || $response->status() === 429;
                } catch (\Throwable) {
                    $ok = false;
                    $retry = true;
                }
                $state = $ok ? 'published' : ($retry && $w->attempts < 5 ? 'pending' : 'failed');
                AutomationWebhook::whereKey($w->id)->where('lease_token', $lease)->update(['state' => $state, 'lease_until' => null, 'next_attempt_at' => $state === 'pending' ? now()->addSeconds(2 ** $w->attempts) : null]);
                $count += (int) $ok;
            });
        }

        return $count;
    }
}
