<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $contact_id
 * @property ?int $crm_lead_id
 * @property int $crm_pipeline_id
 * @property int $crm_stage_id
 * @property string $title
 * @property int $amount_cents
 * @property string $currency
 * @property string $state
 * @property int $version
 */
class CrmOpportunity extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'contact_id', 'crm_lead_id', 'crm_pipeline_id', 'crm_stage_id', 'title', 'amount_cents', 'currency', 'state', 'version'];

    protected $hidden = ['title'];

    protected function casts(): array
    {
        return ['contact_id' => 'integer', 'crm_lead_id' => 'integer', 'crm_pipeline_id' => 'integer', 'crm_stage_id' => 'integer', 'amount_cents' => 'integer', 'version' => 'integer', 'title' => 'encrypted'];
    }
}
