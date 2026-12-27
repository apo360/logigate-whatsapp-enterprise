<?php

namespace App\Application\Messaging;

use App\Jobs\SendMessage;
use App\Models\MessageOutbox;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

final class PublishOutbox
{
    public function publish(int $limit = 100): int
    {
        SimulationOnly::ensure();
        abort_unless(DB::transactionLevel() === 0, 503, 'publisher_requires_committed_outbox');
        $connection = (string) config('messaging.queue_connection');
        abort_unless(config('queue.connections.'.$connection.'.driver') === 'database', 503, 'durable_async_queue_required');
        $rows = MessageOutbox::withoutGlobalScopes()->where(fn ($q) => $q->where('state', 'pending')->orWhere(fn ($q) => $q->where('state', 'publishing')->where('lease_until', '<', now())))->orderBy('id')->limit(min(100, max(1, $limit)))->get(['id', 'tenant_id']);
        $count = 0;
        foreach ($rows as $row) {
            app(TenantContext::class)->run($row->tenant_id, function () use ($row, $connection, &$count): void {
                $lease = (string) Str::uuid();
                $claimed = DB::transaction(function () use ($row, $lease): ?MessageOutbox {
                    $outbox = MessageOutbox::whereKey($row->id)->lockForUpdate()->firstOrFail();
                    if ($outbox->state === 'published' || ($outbox->state === 'publishing' && $outbox->lease_until?->isFuture())) {
                        return null;
                    }
                    $outbox->update(['state' => 'publishing', 'lease_token' => $lease, 'lease_until' => now()->addMinute()]);

                    return $outbox;
                });
                if (! $claimed) {
                    return;
                }
                // Se houver crash depois de push, a repetição do job é absorvida pela tentativa.
                Queue::connection($connection)->pushOn((string) config('messaging.queue'), new SendMessage($row->tenant_id, $claimed->message_attempt_id));
                $updated = MessageOutbox::whereKey($row->id)->where('lease_token', $lease)->update(['state' => 'published', 'published_at' => now(), 'lease_until' => null]);
                $count += $updated;
            });
        }

        return $count;
    }
}
