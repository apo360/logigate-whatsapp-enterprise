<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $automation_run_id
 * @property int $position
 * @property string $kind
 * @property ?int $conversation_reply_id
 * @property ?int $outbound_message_id
 * @property ?int $contact_consent_id
 */
class AutomationStep extends Model
{
    use BelongsToTenant;

    protected $fillable = ['automation_run_id', 'position', 'kind', 'outbound_message_id', 'conversation_reply_id', 'contact_consent_id'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['automation_run_id' => 'integer', 'position' => 'integer', 'outbound_message_id' => 'integer', 'conversation_reply_id' => 'integer', 'contact_consent_id' => 'integer'];
    }
}
