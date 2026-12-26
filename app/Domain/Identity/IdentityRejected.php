<?php

namespace App\Domain\Identity;

final class IdentityRejected extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('A sessão da conta não é válida. Entre novamente.');
    }
}
