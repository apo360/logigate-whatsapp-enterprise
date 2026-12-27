<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $channel_account_id
 * @property int $conversation_id
 * @property string $kind
 */
class WorkspaceChange extends Model
{
    use BelongsToTenant;

    protected $fillable = ['channel_account_id', 'conversation_id', 'kind'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['channel_account_id' => 'integer', 'conversation_id' => 'integer'];
    }
}
