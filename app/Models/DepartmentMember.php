<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $department_id
 * @property int $user_id
 * @property bool $is_active
 * @property bool $available
 * @property int $capacity
 */
class DepartmentMember extends Model
{
    use BelongsToTenant;

    protected $fillable = ['department_id', 'user_id', 'is_active', 'available', 'capacity'];

    protected function casts(): array
    {
        return ['department_id' => 'integer', 'user_id' => 'integer', 'is_active' => 'boolean', 'available' => 'boolean', 'capacity' => 'integer'];
    }
}
