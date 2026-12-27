<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $conversation_id
 * @property ?int $actor_id
 * @property string $kind
 * @property ?int $from_user_id
 * @property ?int $to_user_id
 * @property ?int $department_id
 */
class AssignmentEvent extends Model
{
    use BelongsToTenant;

    protected $fillable = ['conversation_id', 'actor_id', 'kind', 'from_user_id', 'to_user_id', 'department_id'];

    protected function casts(): array
    {
        return ['conversation_id' => 'integer', 'actor_id' => 'integer', 'from_user_id' => 'integer', 'to_user_id' => 'integer', 'department_id' => 'integer'];
    }
}
