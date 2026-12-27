<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $conversation_id
 * @property ?int $inbound_delivery_id
 * @property ?int $actor_id
 * @property string $direction
 * @property string $kind
 * @property ?string $body
 * @property ?string $provider_id
 * @property Carbon $occurred_at
 */
class ConversationMessage extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'conversation_id', 'inbound_delivery_id', 'actor_id', 'direction', 'kind', 'body', 'provider_id', 'occurred_at'];

    protected $hidden = ['body', 'provider_id'];

    protected function casts(): array
    {
        return ['conversation_id' => 'integer', 'inbound_delivery_id' => 'integer', 'actor_id' => 'integer', 'body' => 'encrypted', 'occurred_at' => 'datetime'];
    }
}
