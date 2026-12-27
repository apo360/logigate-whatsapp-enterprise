<?php

namespace App\Jobs;

use App\Application\Messaging\DispatchMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendMessage implements ShouldQueue
{
    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public int $tenantId, public int $attemptId) {}

    public function handle(DispatchMessage $dispatcher): void
    {
        $dispatcher->handle($this->tenantId, $this->attemptId);
    }
}
