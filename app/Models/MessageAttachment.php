<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** @property int $id
 * @property int $tenant_id
 * @property string $public_id
 * @property int $conversation_message_id
 * @property int $channel_connection_id
 * @property string $media_id
 * @property string $mime
 * @property ?string $filename
 * @property ?string $expected_hash
 * @property ?string $content
 * @property string $state
 * @property int $bytes
 */
class MessageAttachment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['public_id', 'conversation_message_id', 'channel_connection_id', 'media_id', 'mime', 'filename', 'expected_hash', 'content', 'state', 'bytes'];

    protected $hidden = ['content', 'filename'];

    protected function casts(): array
    {
        return ['conversation_message_id' => 'integer', 'channel_connection_id' => 'integer', 'bytes' => 'integer', 'filename' => 'encrypted', 'content' => 'encrypted'];
    }
}
