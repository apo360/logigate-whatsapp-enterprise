<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $channel_account_id
 * @property int $user_id
 */
class ChannelGrant extends Model
{
    use BelongsToTenant;

    protected $fillable = ['channel_account_id', 'user_id'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['channel_account_id' => 'integer', 'user_id' => 'integer'];
    }
}
