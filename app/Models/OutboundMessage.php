<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $channel_account_id
 * @property int $message_template_id
 * @property int $submitted_by
 * @property string $idempotency_hash
 * @property string $fingerprint
 * @property string $recipient
 * @property list<string> $parameters
 * @property string $state
 * @property ?string $delivery_state
 * @property int $state_version
 * @property int $attempt_number
 */
class OutboundMessage extends Model
{
    use BelongsToTenant;

    protected $table = 'outbound_messages';

    protected $attributes = ['state_version' => 1];

    protected $fillable = ['public_id', 'channel_account_id', 'message_template_id', 'submitted_by', 'idempotency_hash', 'fingerprint', 'recipient', 'parameters', 'state', 'delivery_state', 'attempt_number'];

    protected $hidden = ['recipient', 'parameters', 'fingerprint', 'idempotency_hash'];

    protected function casts(): array
    {
        return ['channel_account_id' => 'integer', 'message_template_id' => 'integer', 'submitted_by' => 'integer', 'state_version' => 'integer', 'attempt_number' => 'integer', 'recipient' => 'encrypted', 'parameters' => 'encrypted:array'];
    }
}
