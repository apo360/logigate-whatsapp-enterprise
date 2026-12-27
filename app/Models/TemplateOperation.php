<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $business_account_id
 * @property int $channel_connection_id
 * @property string $name
 * @property string $language
 * @property string $fingerprint
 * @property string $state
 * @property ?string $error_code
 */
class TemplateOperation extends Model
{
    use BelongsToTenant;

    protected $table = 'template_operations';

    protected $fillable = ['business_account_id', 'channel_connection_id', 'name', 'language', 'fingerprint', 'state', 'error_code'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['business_account_id' => 'integer', 'channel_connection_id' => 'integer'];
    }
}
