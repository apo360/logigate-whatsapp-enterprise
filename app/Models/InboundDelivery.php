<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $provider_application_id
 * @property string $provider_id_hash
 * @property string $fingerprint
 * @property ?int $tenant_id
 * @property array<string,mixed>|null $payload
 * @property string $state
 * @property ?string $reason
 * @property ?Carbon $next_attempt_at
 */
class InboundDelivery extends Model
{
    protected $fillable = ['provider_application_id', 'provider_id_hash', 'fingerprint', 'tenant_id', 'payload', 'state', 'reason', 'next_attempt_at'];

    protected $hidden = ['payload', 'fingerprint'];

    protected function casts(): array
    {
        return ['provider_application_id' => 'integer', 'tenant_id' => 'integer', 'payload' => 'encrypted:array', 'next_attempt_at' => 'datetime'];
    }
}
