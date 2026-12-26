<?php

namespace App\Domain\Identity;

interface CentralIdentityProvider
{
    public function authorizationUrl(string $state, #[\SensitiveParameter] string $verifier): string;

    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] string $verifier): CentralLogin;

    public function validate(#[\SensitiveParameter] string $token): CentralAccount;

    public function registerSession(#[\SensitiveParameter] string $token, string $centralId, string $clientId): void;

    public function revoke(#[\SensitiveParameter] string $token): void;
}
