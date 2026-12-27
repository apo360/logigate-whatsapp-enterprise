<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $contact_id
 * @property string $title
 * @property string $state
 * @property int $created_by
 */
class CrmLead extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'contact_id', 'title', 'state', 'created_by'];

    protected $hidden = ['title'];

    protected function casts(): array
    {
        return ['contact_id' => 'integer', 'created_by' => 'integer', 'title' => 'encrypted'];
    }
}
