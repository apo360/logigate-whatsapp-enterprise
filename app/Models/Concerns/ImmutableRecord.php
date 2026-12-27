<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

trait ImmutableRecord
{
    protected static function bootImmutableRecord(): void
    {
        static::updating(function (Model $model): void {
            throw new \LogicException('Historical records are immutable.');
        });
        static::deleting(function (Model $model): void {
            throw new \LogicException('Historical records cannot be deleted.');
        });
    }
}
