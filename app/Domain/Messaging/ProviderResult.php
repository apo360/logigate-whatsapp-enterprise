<?php

namespace App\Domain\Messaging;

final readonly class ProviderResult
{
    public function __construct(public string $state, public ?string $providerId = null, public ?string $errorCode = null) {}
}
