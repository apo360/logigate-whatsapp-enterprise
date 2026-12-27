<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $campaign_recipient_id
 * @property int $amount_cents
 * @property string $state
 */
class CampaignCost extends Model
{
    use BelongsToTenant;

    protected $fillable = ['campaign_recipient_id', 'amount_cents', 'state'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['campaign_recipient_id' => 'integer', 'amount_cents' => 'integer'];
    }
}
