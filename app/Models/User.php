<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/** @property int $id
 * @property string $issuer
 * @property string $subject
 * @property string $name
 * @property string|null $email
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_timestamp
 * @property int $two_factor_version
 */
class User extends Authenticatable
{
    use HasRoles;

    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'two_factor_version' => 0];

    protected $hidden = ['two_factor_secret', 'two_factor_last_timestamp'];

    protected string $guard_name = 'web';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'two_factor_secret' => 'encrypted', 'two_factor_confirmed_at' => 'datetime', 'two_factor_version' => 'integer', 'two_factor_last_timestamp' => 'integer'];
    }
}
