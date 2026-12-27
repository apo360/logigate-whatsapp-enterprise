<?php

namespace App\Domain\Messaging;

interface MessagingProvider
{
    /** @param list<string> $parameters */
    public function send(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, string $name, string $language, #[\SensitiveParameter] array $parameters): ProviderResult;

    public function sendAuthentication(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, string $name, string $language, #[\SensitiveParameter] string $code): ProviderResult;

    public function sendText(string $phoneId, string $version, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $recipient, #[\SensitiveParameter] string $body): ProviderResult;
}
