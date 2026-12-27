<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $erp_integration_id
 * @property int $version
 * @property string $token_hash
 * @property string $shared_secret
 * @property list<string> $scopes
 * @property ?Carbon $expires_at
 * @property ?Carbon $revoked_at
 */
class ErpCredential extends Model
{
    use BelongsToTenant;

    protected $fillable = ['erp_integration_id', 'version', 'token_hash', 'shared_secret', 'scopes', 'expires_at', 'revoked_at'];

    protected $hidden = ['token_hash', 'shared_secret'];

    protected static function booted(): void
    {
        static::updating(function (self $model): void {
            if ($model->isDirty(['tenant_id', 'erp_integration_id', 'version', 'token_hash', 'shared_secret'])) {
                throw new \LogicException('Credential rotation requires a new version.');
            }
        });
    }

    protected function casts(): array
    {
        return ['erp_integration_id' => 'integer', 'version' => 'integer', 'shared_secret' => 'encrypted', 'scopes' => 'array', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
