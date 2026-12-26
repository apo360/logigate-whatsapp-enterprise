<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $user_id
 * @property bool $is_active
 * @property bool $is_owner
 */
class Membership extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'is_owner' => false];

    protected function casts(): array
    {
        return ['tenant_id' => 'integer', 'user_id' => 'integer', 'is_active' => 'boolean', 'is_owner' => 'boolean'];
    }
}
