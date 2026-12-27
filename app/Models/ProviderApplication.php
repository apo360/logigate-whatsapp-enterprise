<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $external_id
 * @property string $app_secret
 * @property string $verify_token
 */
class ProviderApplication extends Model
{
    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            $model->public_id ??= (string) Str::ulid();
        });
    }

    protected $table = 'provider_applications';

    protected $fillable = ['public_id', 'name', 'external_id', 'app_secret', 'verify_token'];

    protected $hidden = ['app_secret', 'verify_token'];

    protected function casts(): array
    {
        return ['app_secret' => 'encrypted', 'verify_token' => 'encrypted'];
    }
}
