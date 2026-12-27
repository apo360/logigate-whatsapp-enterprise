<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property int $created_by
 * @property int $channel_account_id
 * @property int $contact_segment_id
 * @property int $template_version_id
 * @property list<string> $parameters
 * @property list<int> $excluded_contacts
 * @property string $state
 * @property int $revision
 * @property int $budget_cents
 * @property int $unit_cost_cents
 * @property int $reserved_cents
 * @property string $currency
 * @property Carbon $scheduled_at
 */
class Campaign extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'created_by', 'channel_account_id', 'contact_segment_id', 'template_version_id', 'parameters', 'excluded_contacts', 'state', 'revision', 'budget_cents', 'unit_cost_cents', 'reserved_cents', 'currency', 'scheduled_at'];

    protected $hidden = ['parameters'];

    protected function casts(): array
    {
        return ['created_by' => 'integer', 'channel_account_id' => 'integer', 'contact_segment_id' => 'integer', 'template_version_id' => 'integer', 'revision' => 'integer', 'budget_cents' => 'integer', 'unit_cost_cents' => 'integer', 'reserved_cents' => 'integer', 'parameters' => 'encrypted:array', 'excluded_contacts' => 'array', 'scheduled_at' => 'datetime'];
    }
}
