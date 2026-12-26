<?php

namespace App\Domain\System;

final readonly class SystemStatus
{
    public function __construct(
        public string $name,
        public string $version,
        public string $stage,
    ) {}

    /** @return array{name: string, version: string, stage: string} */
    public function toArray(): array
    {
        return ['name' => $this->name, 'version' => $this->version, 'stage' => $this->stage];
    }
}
