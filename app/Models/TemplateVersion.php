<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property int $message_template_id
 * @property int $revision
 * @property string $external_id
 * @property string $category
 * @property string $status
 * @property list<array<string,mixed>> $components
 * @property ?string $rejection_reason
 * @property string $definition_hash
 */
class TemplateVersion extends Model
{
    use BelongsToTenant;
    use ImmutableRecord;

    protected $table = 'template_versions';

    protected $fillable = ['message_template_id', 'revision', 'external_id', 'category', 'status', 'components', 'definition_hash', 'rejection_reason'];

    protected $hidden = [];

    protected function casts(): array
    {
        return ['message_template_id' => 'integer', 'revision' => 'integer', 'components' => 'array'];
    }
}
