<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $crm_pipeline_id
 * @property string $name
 * @property int $position
 * @property int $probability
 */
class CrmStage extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'crm_pipeline_id', 'name', 'position', 'probability'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['crm_pipeline_id' => 'integer', 'position' => 'integer', 'probability' => 'integer'];
    }
}
