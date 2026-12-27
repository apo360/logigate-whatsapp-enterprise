<?php

namespace App\Application\Erp;

use App\Models\AuditEvent;
use App\Models\ErpIntegration;
use App\Models\User;
use App\Support\SimulationOnly;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

final class PauseIntegration
{
    public function handle(ErpIntegration $integration, User $actor, string $reference): ErpIntegration
    {
        SimulationOnly::ensure();
        abort_unless(app(TenantContext::class)->permits($actor, 'channels.manage') && preg_match('/^[A-Za-z0-9_\-]{1,64}$/D', $reference), 403);

        return DB::transaction(function () use ($integration, $actor, $reference): ErpIntegration {
            $i = ErpIntegration::whereKey($integration->id)->lockForUpdate()->firstOrFail();
            $before = $i->epoch;
            if ($i->accepting || ! $i->dispatch_paused) {
                $i->update(['accepting' => false, 'dispatch_paused' => true, 'epoch' => $before + 1]);
            }
            AuditEvent::create(['actor_id' => $actor->id, 'event' => 'erp.integration.paused', 'subject_type' => 'erp_integration', 'subject_id' => $i->public_id, 'created_at' => now(), 'metadata' => ['case_reference' => $reference, 'previous_epoch' => $before, 'epoch' => $i->epoch]]);

            return $i;
        });
    }
}
