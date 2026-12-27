<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $channel_account_id
 * @property int $channel_credential_id
 * @property int $provider_application_id
 * @property string $waba_id
 * @property string $phone_id
 * @property string $graph_version
 */
class ChannelConnection extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $table = 'channel_connections';

    protected $fillable = ['channel_account_id', 'channel_credential_id', 'provider_application_id', 'waba_id', 'phone_id', 'graph_version'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['channel_account_id' => 'integer', 'channel_credential_id' => 'integer', 'provider_application_id' => 'integer'];
    }
}
