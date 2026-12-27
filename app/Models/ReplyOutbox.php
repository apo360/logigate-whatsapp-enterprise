<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $conversation_reply_id
 * @property string $state
 * @property ?string $lease_token
 * @property ?Carbon $lease_until
 */
class ReplyOutbox extends Model
{
    use BelongsToTenant;

    protected $fillable = ['conversation_reply_id', 'state', 'lease_token', 'lease_until'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['conversation_reply_id' => 'integer', 'lease_until' => 'datetime'];
    }
}
