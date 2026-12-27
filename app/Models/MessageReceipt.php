<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $message_attempt_id
 * @property int $meta_inbox_event_id
 * @property string $status
 * @property int $provider_timestamp
 * @property ?string $error_code
 */
class MessageReceipt extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $table = 'message_receipts';

    protected $fillable = ['message_attempt_id', 'meta_inbox_event_id', 'status', 'provider_timestamp', 'error_code'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['message_attempt_id' => 'integer', 'meta_inbox_event_id' => 'integer', 'provider_timestamp' => 'integer'];
    }
}
