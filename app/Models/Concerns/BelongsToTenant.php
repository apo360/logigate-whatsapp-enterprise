<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait BelongsToTenant
{
    public function initializeBelongsToTenant(): void
    {
        $this->mergeCasts(['tenant_id' => 'integer']);
    }

    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $id = app(TenantContext::class)->id();
            $id ? $query->where($query->getModel()->qualifyColumn('tenant_id'), $id) : $query->whereRaw('1 = 0');
        });
        static::saving(function (Model $model): void {
            $id = app(TenantContext::class)->id();
            abort_unless($id && (! $model->getAttribute('tenant_id') || (int) $model->getAttribute('tenant_id') === $id), 403);
            if ($model->exists) {
                abort_unless((int) $model->getOriginal('tenant_id') === $id, 403);
            }
            $model->setAttribute('tenant_id', $id);
        });
        static::creating(function (Model $model): void {
            if (in_array('public_id', $model->getFillable(), true)) {
                $model->setAttribute('public_id', (string) Str::ulid());
            }
        });
    }
}
