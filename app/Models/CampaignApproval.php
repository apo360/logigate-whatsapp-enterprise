<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $campaign_id
 * @property int $revision
 * @property int $approved_by
 * @property string $definition_hash
 * @property int $audience_count
 */
class CampaignApproval extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $fillable = ['campaign_id', 'revision', 'approved_by', 'definition_hash', 'audience_count'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['campaign_id' => 'integer', 'revision' => 'integer', 'approved_by' => 'integer', 'audience_count' => 'integer'];
    }
}
