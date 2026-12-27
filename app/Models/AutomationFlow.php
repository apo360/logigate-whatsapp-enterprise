<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $created_by
 * @property string $name
 * @property string $trigger
 * @property int $revision
 * @property string $state
 */
class AutomationFlow extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'created_by', 'name', 'trigger', 'revision', 'state'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['created_by' => 'integer', 'revision' => 'integer'];
    }
}
