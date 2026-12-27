<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $message_attempt_id
 * @property string $state
 * @property ?string $lease_token
 * @property ?Carbon $lease_until
 * @property ?Carbon $published_at
 */
class MessageOutbox extends Model
{
    use BelongsToTenant;

    protected $table = 'message_outbox';

    protected $fillable = ['message_attempt_id', 'state', 'lease_token', 'lease_until', 'published_at'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['message_attempt_id' => 'integer', 'lease_until' => 'datetime', 'published_at' => 'datetime'];
    }
}
