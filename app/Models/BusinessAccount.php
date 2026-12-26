<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property string $external_id
 * @property string $environment
 */
class BusinessAccount extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'external_id', 'environment'];
}
