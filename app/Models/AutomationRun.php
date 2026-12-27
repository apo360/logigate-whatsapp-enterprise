<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $automation_version_id
 * @property int $contact_id
 * @property ?int $conversation_id
 * @property string $event_hash
 * @property string $state
 * @property int $cursor
 * @property Carbon $run_at
 * @property ?string $error_code
 * @property int $depth
 */
class AutomationRun extends Model
{
    use BelongsToTenant;

    protected $fillable = ['depth', 'public_id', 'automation_version_id', 'contact_id', 'conversation_id', 'event_hash', 'state', 'cursor', 'run_at', 'error_code'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['depth' => 'integer', 'automation_version_id' => 'integer', 'contact_id' => 'integer', 'conversation_id' => 'integer', 'cursor' => 'integer', 'run_at' => 'datetime'];
    }
}
