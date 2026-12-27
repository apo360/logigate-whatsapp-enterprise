<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $automation_flow_id
 * @property int $revision
 * @property array<string,mixed> $definition
 */
class AutomationVersion extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $fillable = ['automation_flow_id', 'revision', 'definition'];

    protected $hidden = ['definition'];

    protected function casts(): array
    {
        return ['automation_flow_id' => 'integer', 'revision' => 'integer', 'definition' => 'encrypted:array'];
    }
}
