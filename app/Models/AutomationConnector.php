<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property string $base_url
 * @property string $secret
 * @property bool $is_active
 */
class AutomationConnector extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'base_url', 'secret', 'is_active'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'secret' => 'encrypted'];
    }
}
