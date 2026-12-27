<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $business_account_id
 * @property string $name
 * @property string $language
 * @property int $revision
 */
class MessageTemplate extends Model
{
    use BelongsToTenant;

    protected $table = 'message_templates';

    protected $fillable = ['public_id', 'business_account_id', 'name', 'language', 'revision'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['business_account_id' => 'integer', 'revision' => 'integer'];
    }
}
