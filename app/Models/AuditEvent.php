<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected $fillable = ['actor_id', 'event', 'subject_type', 'subject_id', 'metadata', 'created_at'];

    protected $casts = ['metadata' => 'array', 'created_at' => 'datetime'];
}
