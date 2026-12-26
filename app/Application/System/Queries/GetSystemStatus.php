<?php

namespace App\Application\System\Queries;

use App\Domain\System\SystemStatus;

final readonly class GetSystemStatus
{
    public function __construct(private SystemStatus $status) {}

    public function execute(): SystemStatus
    {
        return $this->status;
    }
}
