<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $channel_account_id
 * @property int $version
 * @property string $access_token
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 */
class ChannelCredential extends Model
{
    use BelongsToTenant;

    protected $fillable = ['channel_account_id', 'version', 'access_token', 'expires_at', 'revoked_at', 'created_by'];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return ['access_token' => 'encrypted', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
