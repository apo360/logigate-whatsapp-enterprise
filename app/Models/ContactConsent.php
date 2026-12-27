<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $contact_id
 * @property int $channel_account_id
 * @property string $purpose
 * @property int $version
 * @property string $state
 * @property string $evidence_hash
 * @property ?int $actor_id
 * @property string $phone_hash
 */
class ContactConsent extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $fillable = ['phone_hash', 'contact_id', 'channel_account_id', 'purpose', 'version', 'state', 'evidence_hash', 'actor_id'];

    protected $hidden = ['evidence_hash'];

    protected function casts(): array
    {
        return ['contact_id' => 'integer', 'channel_account_id' => 'integer', 'version' => 'integer', 'actor_id' => 'integer'];
    }
}
