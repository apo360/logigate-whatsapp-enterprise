<?php

namespace App\Jobs;

use App\Application\Inbox\DispatchReply;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendConversationReply implements ShouldQueue
{
    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public int $tenantId, public int $replyId) {}

    public function handle(DispatchReply $service): void
    {
        $service->handle($this->tenantId, $this->replyId);
    }
}
