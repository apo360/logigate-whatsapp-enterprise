<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $contact_id
 * @property int $assigned_user_id
 * @property string $kind
 * @property string $subject
 * @property ?string $body
 * @property Carbon $due_at
 * @property ?Carbon $completed_at
 */
class CrmActivity extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'contact_id', 'assigned_user_id', 'kind', 'subject', 'body', 'due_at', 'completed_at'];

    protected $hidden = ['subject', 'body'];

    protected function casts(): array
    {
        return ['contact_id' => 'integer', 'assigned_user_id' => 'integer', 'subject' => 'encrypted', 'body' => 'encrypted', 'due_at' => 'datetime', 'completed_at' => 'datetime'];
    }
}
