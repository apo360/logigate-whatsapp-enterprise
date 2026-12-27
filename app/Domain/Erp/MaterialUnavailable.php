<?php

namespace App\Domain\Erp;

final class MaterialUnavailable extends \RuntimeException
{
    public function __construct(public readonly string $failureCode = 'material_unavailable')
    {
        parent::__construct('Material unavailable.');
    }
}
