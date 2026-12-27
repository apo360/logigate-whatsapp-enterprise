<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $tenant_id
 * @property int $erp_integration_id
 * @property int $erp_credential_id
 * @property int $outbound_message_id
 * @property string $notification_id
 * @property int $attempt
 * @property int $epoch
 * @property string $purpose
 * @property string $material_reference
 * @property Carbon $expires_at
 * @property string $idempotency_hash
 * @property string $fingerprint
 */
class ErpSubmission extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $fillable = ['erp_integration_id', 'erp_credential_id', 'outbound_message_id', 'notification_id', 'attempt', 'epoch', 'purpose', 'material_reference', 'expires_at', 'idempotency_hash', 'fingerprint'];

    protected $hidden = ['material_reference', 'idempotency_hash', 'fingerprint'];

    protected function casts(): array
    {
        return ['erp_integration_id' => 'integer', 'erp_credential_id' => 'integer', 'outbound_message_id' => 'integer', 'attempt' => 'integer', 'epoch' => 'integer', 'expires_at' => 'datetime'];
    }
}
