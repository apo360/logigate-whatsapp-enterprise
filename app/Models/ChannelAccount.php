<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $business_account_id
 * @property string $public_id
 * @property string $name
 * @property string $external_phone_id
 * @property string|null $phone_e164
 * @property string $state
 */
class ChannelAccount extends Model
{
    use BelongsToTenant;

    protected $casts = ['business_account_id' => 'integer'];

    protected $fillable = ['public_id', 'business_account_id', 'name', 'external_phone_id', 'phone_e164', 'state'];
}
