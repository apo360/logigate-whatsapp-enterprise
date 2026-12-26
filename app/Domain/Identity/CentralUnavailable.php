<?php

namespace App\Domain\Identity;

final class CentralUnavailable extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Não foi possível confirmar a conta na central. Tente novamente mais tarde.');
    }
}
