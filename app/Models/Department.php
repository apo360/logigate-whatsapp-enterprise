<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property string $name
 * @property string $timezone
 * @property array<string,mixed> $schedule
 * @property int $first_response_seconds
 * @property int $resolution_seconds
 * @property ?int $escalation_department_id
 */
class Department extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'name', 'timezone', 'schedule', 'first_response_seconds', 'resolution_seconds', 'escalation_department_id'];

    protected function casts(): array
    {
        return ['first_response_seconds' => 'integer', 'resolution_seconds' => 'integer', 'escalation_department_id' => 'integer', 'schedule' => 'array'];
    }
}
