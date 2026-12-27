<?php

namespace App\Domain\Inbox;

interface MediaProvider
{
    public function fetch(string $mediaId, string $version, #[\SensitiveParameter] string $token): string;
}
