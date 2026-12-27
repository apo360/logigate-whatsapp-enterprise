<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $campaign_id
 * @property int $contact_id
 * @property int $contact_consent_id
 * @property string $phone_hash
 * @property list<string> $parameters
 * @property ?int $outbound_message_id
 * @property string $state
 * @property ?string $reason
 * @property ?Carbon $reserved_at
 */
class CampaignRecipient extends Model
{
    use BelongsToTenant;

    protected $fillable = ['campaign_id', 'contact_id', 'contact_consent_id', 'phone_hash', 'parameters', 'outbound_message_id', 'state', 'reason', 'reserved_at'];

    protected $hidden = ['parameters', 'phone_hash'];

    protected function casts(): array
    {
        return ['campaign_id' => 'integer', 'contact_id' => 'integer', 'contact_consent_id' => 'integer', 'outbound_message_id' => 'integer', 'parameters' => 'encrypted:array', 'reserved_at' => 'datetime'];
    }
}
