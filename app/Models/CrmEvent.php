<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $contact_id
 * @property ?int $actor_id
 * @property string $kind
 * @property array<string,mixed> $metadata
 */
class CrmEvent extends Model
{
    use BelongsToTenant;

    protected $fillable = ['contact_id', 'actor_id', 'kind', 'metadata'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['contact_id' => 'integer', 'actor_id' => 'integer', 'metadata' => 'array'];
    }
}
