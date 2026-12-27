<?php

namespace App\Domain\Erp;

use App\Domain\Messaging\ProviderResult;

final readonly class SensitiveMaterial
{
    /** @param list<string> $parameters */
    public function __construct(#[\SensitiveParameter] private string $recipient, #[\SensitiveParameter] private ?string $code, #[\SensitiveParameter] private array $parameters) {}

    public function consume(\Closure $use): ProviderResult
    {
        return $use($this->recipient, $this->code, $this->parameters);
    }

    /** @return array<string,string> */
    public function __debugInfo(): array
    {
        return ['material' => '[REDACTED]'];
    }

    /** @return array<never,never> */
    public function __serialize(): array
    {
        throw new \LogicException('Sensitive material cannot be serialized.');
    }
}
