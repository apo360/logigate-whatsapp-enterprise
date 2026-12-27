<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property string $phone
 * @property string $phone_hash
 * @property list<string> $tags
 * @property array<string,mixed>|null $custom_fields
 * @property bool $suppressed
 * @property ?int $crm_company_id
 * @property ?int $created_by
 */
class Contact extends Model
{
    use BelongsToTenant;

    protected $fillable = ['crm_company_id', 'created_by', 'public_id', 'name', 'phone', 'phone_hash', 'tags', 'custom_fields', 'suppressed'];

    protected $hidden = ['name', 'phone', 'phone_hash', 'custom_fields'];

    protected function casts(): array
    {
        return ['crm_company_id' => 'integer', 'created_by' => 'integer', 'suppressed' => 'boolean', 'name' => 'encrypted', 'phone' => 'encrypted', 'tags' => 'array', 'custom_fields' => 'encrypted:array'];
    }
}
