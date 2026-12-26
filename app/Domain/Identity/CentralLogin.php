<?php

namespace App\Domain\Identity;

final readonly class CentralLogin
{
    public function __construct(public CentralAccount $account, #[\SensitiveParameter] private string $token, public int $expiresIn, public ?string $centralSessionId) {}

    public function token(): string
    {
        return $this->token;
    }

    public function __debugInfo(): array
    {
        return ['subject' => $this->account->subject, 'expires_in' => $this->expiresIn];
    }
}
