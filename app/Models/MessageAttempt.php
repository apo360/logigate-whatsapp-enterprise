<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $outbound_message_id
 * @property int $channel_connection_id
 * @property int $template_version_id
 * @property int $number
 * @property string $state
 * @property ?string $provider_id
 * @property ?string $provider_id_hash
 * @property ?string $error_code
 * @property ?Carbon $started_at
 * @property ?Carbon $completed_at
 */
class MessageAttempt extends Model
{
    use BelongsToTenant;

    protected $table = 'message_attempts';

    protected $fillable = ['outbound_message_id', 'channel_connection_id', 'template_version_id', 'number', 'state', 'provider_id', 'provider_id_hash', 'error_code', 'started_at', 'completed_at'];

    protected $hidden = ['provider_id', 'provider_id_hash'];

    protected function casts(): array
    {
        return ['outbound_message_id' => 'integer', 'channel_connection_id' => 'integer', 'template_version_id' => 'integer', 'number' => 'integer', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }
}
