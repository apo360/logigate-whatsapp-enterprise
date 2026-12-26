<?php

namespace App\Domain\Identity;

final readonly class CentralAccount
{
    public function __construct(public string $subject, public string $name, public ?string $email) {}
}
