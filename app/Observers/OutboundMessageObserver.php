<?php

namespace App\Observers;

use App\Application\Campaigns\Campaigns;
use App\Application\Erp\StatusEvents;
use App\Models\ErpSubmission;
use App\Models\OutboundMessage;
use Illuminate\Support\Facades\DB;

final class OutboundMessageObserver
{
    public function updating(OutboundMessage $message): void
    {
        if ($message->isDirty(['state', 'delivery_state'])) {
            abort_if(ErpSubmission::where('outbound_message_id', $message->id)->exists() && DB::transactionLevel() === 0, 503, 'erp_status_requires_transaction');
            $message->state_version++;
        }
    }

    public function updated(OutboundMessage $message): void
    {
        if ($message->wasChanged(['state', 'delivery_state'])) {
            app(StatusEvents::class)->record($message);
            app(Campaigns::class)->project($message);
        }
    }
}
