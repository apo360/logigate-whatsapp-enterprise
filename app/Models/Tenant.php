<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** @property int $id
 * @property string $public_id
 * @property string $issuer
 * @property string $external_id
 * @property string $name
 * @property bool $is_active
 */
class Tenant extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::creating(fn (Tenant $tenant) => $tenant->public_id ??= (string) Str::ulid());
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
