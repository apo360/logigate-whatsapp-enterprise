<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property ?string $reference
 */
class CrmCompany extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'reference'];

    protected $hidden = ['name', 'reference'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'reference' => 'encrypted'];
    }
}
