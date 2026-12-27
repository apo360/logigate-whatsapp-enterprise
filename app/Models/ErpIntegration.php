<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property string $origin
 * @property int $actor_id
 * @property int $channel_account_id
 * @property ?int $authentication_template_id
 * @property ?int $utility_template_id
 * @property string $base_url
 * @property int $epoch
 * @property bool $dispatch_paused
 * @property bool $accepting
 * @property bool $is_active
 */
class ErpIntegration extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'origin', 'actor_id', 'channel_account_id', 'authentication_template_id', 'utility_template_id', 'base_url', 'epoch', 'dispatch_paused', 'accepting', 'is_active'];

    protected $hidden = [];

    protected static function booted(): void
    {
        static::updating(function (self $model): void {
            if ($model->isDirty(['tenant_id', 'origin', 'actor_id', 'channel_account_id', 'authentication_template_id', 'utility_template_id', 'base_url'])) {
                throw new \LogicException('Verified ERP routing is immutable.');
            }
        });
    }

    protected function casts(): array
    {
        return ['actor_id' => 'integer', 'channel_account_id' => 'integer', 'authentication_template_id' => 'integer', 'utility_template_id' => 'integer', 'epoch' => 'integer', 'dispatch_paused' => 'boolean', 'accepting' => 'boolean', 'is_active' => 'boolean'];
    }
}
