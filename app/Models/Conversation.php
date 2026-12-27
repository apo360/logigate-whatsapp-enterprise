<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $channel_account_id
 * @property int $contact_id
 * @property string $state
 * @property int $version
 * @property ?Carbon $last_inbound_at
 * @property ?Carbon $first_response_at
 * @property ?Carbon $closed_at
 * @property ?int $department_id
 * @property ?int $assigned_user_id
 * @property int $priority
 * @property ?Carbon $waiting_since
 * @property ?Carbon $response_due_at
 * @property ?Carbon $resolution_due_at
 * @property ?Carbon $escalated_at
 * @property ?int $response_seconds
 */
class Conversation extends Model
{
    use BelongsToTenant;

    protected $fillable = ['department_id', 'assigned_user_id', 'priority', 'waiting_since', 'response_due_at', 'resolution_due_at', 'escalated_at', 'response_seconds', 'public_id', 'channel_account_id', 'contact_id', 'state', 'version', 'last_inbound_at', 'first_response_at', 'closed_at'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['department_id' => 'integer', 'assigned_user_id' => 'integer', 'priority' => 'integer', 'waiting_since' => 'datetime', 'response_due_at' => 'datetime', 'resolution_due_at' => 'datetime', 'escalated_at' => 'datetime', 'response_seconds' => 'integer', 'channel_account_id' => 'integer', 'contact_id' => 'integer', 'version' => 'integer', 'last_inbound_at' => 'datetime', 'first_response_at' => 'datetime', 'closed_at' => 'datetime'];
    }
}
