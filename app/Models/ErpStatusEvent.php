<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $event_id
 * @property int $erp_submission_id
 * @property int $state_version
 * @property array<string,mixed> $payload
 * @property string $state
 * @property int $deliveries
 * @property ?string $lease_token
 * @property ?Carbon $lease_until
 * @property ?Carbon $next_attempt_at
 * @property ?string $error_code
 */
class ErpStatusEvent extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'erp_submission_id', 'state_version', 'payload', 'state', 'deliveries', 'lease_token', 'lease_until', 'next_attempt_at', 'error_code'];

    protected $hidden = ['payload'];

    protected static function booted(): void
    {
        static::updating(function (self $model): void {
            if ($model->isDirty(['tenant_id', 'event_id', 'erp_submission_id', 'state_version', 'payload'])) {
                throw new \LogicException('Status event identity and payload are immutable.');
            }
        });
    }

    protected function casts(): array
    {
        return ['erp_submission_id' => 'integer', 'state_version' => 'integer', 'deliveries' => 'integer', 'payload' => 'array', 'lease_until' => 'datetime', 'next_attempt_at' => 'datetime'];
    }
}
