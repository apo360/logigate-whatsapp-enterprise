<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** @property string $id
 * @property int $user_id
 * @property string $session_hash
 * @property string $access_token
 * @property string|null $central_session_id
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 */
class ExternalSession extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $hidden = ['access_token', 'session_hash', 'central_session_id'];

    protected static function booted(): void
    {
        static::creating(fn (ExternalSession $session) => $session->id ??= (string) Str::ulid());
    }

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'access_token' => 'encrypted', 'expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
