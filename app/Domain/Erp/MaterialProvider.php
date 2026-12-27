<?php

namespace App\Domain\Erp;

interface MaterialProvider
{
    /** @param array<string,mixed> $context */
    public function fetch(string $baseUrl, #[\SensitiveParameter] string $secret, int $keyVersion, array $context): SensitiveMaterial;
}
