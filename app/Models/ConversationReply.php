<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $conversation_id
 * @property int $actor_id
 * @property int $channel_connection_id
 * @property string $idempotency_hash
 * @property string $fingerprint
 * @property string $body
 * @property string $state
 * @property ?string $provider_id
 * @property ?string $provider_id_hash
 * @property ?string $delivery_state
 * @property ?string $error_code
 * @property ?Carbon $started_at
 */
class ConversationReply extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'conversation_id', 'actor_id', 'channel_connection_id', 'idempotency_hash', 'fingerprint', 'body', 'state', 'provider_id', 'provider_id_hash', 'delivery_state', 'error_code', 'started_at'];

    protected $hidden = ['body', 'idempotency_hash', 'fingerprint', 'provider_id'];

    protected function casts(): array
    {
        return ['conversation_id' => 'integer', 'actor_id' => 'integer', 'channel_connection_id' => 'integer', 'body' => 'encrypted', 'started_at' => 'datetime'];
    }
}
