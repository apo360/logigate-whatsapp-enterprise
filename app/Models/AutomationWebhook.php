<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $event_id
 * @property int $automation_connector_id
 * @property int $automation_step_id
 * @property array<string,mixed> $payload
 * @property string $state
 * @property int $attempts
 * @property ?Carbon $next_attempt_at
 * @property ?string $lease_token
 * @property ?Carbon $lease_until
 */
class AutomationWebhook extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'automation_connector_id', 'automation_step_id', 'payload', 'state', 'attempts', 'next_attempt_at', 'lease_token', 'lease_until'];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['automation_connector_id' => 'integer', 'automation_step_id' => 'integer', 'attempts' => 'integer', 'payload' => 'array', 'next_attempt_at' => 'datetime', 'lease_until' => 'datetime'];
    }
}
