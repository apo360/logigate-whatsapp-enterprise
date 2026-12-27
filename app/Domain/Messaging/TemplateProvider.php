<?php

namespace App\Domain\Messaging;

interface TemplateProvider
{
    /** @param array<string,mixed> $data
     * @return array{state:string,data:array<string,mixed>} */
    public function templates(string $method, string $waba, string $version, #[\SensitiveParameter] string $token, array $data): array;
}
