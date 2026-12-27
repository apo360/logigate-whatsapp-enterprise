<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $provider_application_id
 * @property string $provider_id_hash
 * @property ?Carbon $next_attempt_at
 * @property string $event_hash
 * @property array<string,mixed> $event
 * @property ?int $tenant_id
 * @property string $state
 * @property ?string $reason
 */
class MetaInboxEvent extends Model
{
    protected $table = 'meta_inbox_events';

    protected $fillable = ['provider_id_hash', 'next_attempt_at', 'provider_application_id', 'event_hash', 'event', 'tenant_id', 'state', 'reason'];

    protected $hidden = ['event'];

    protected function casts(): array
    {
        return ['next_attempt_at' => 'datetime', 'provider_application_id' => 'integer', 'tenant_id' => 'integer', 'event' => 'array'];
    }
}
