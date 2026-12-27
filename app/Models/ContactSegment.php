<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property array<string,mixed> $criteria
 */
class ContactSegment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'criteria'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }
}
