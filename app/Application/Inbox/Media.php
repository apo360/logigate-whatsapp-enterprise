<?php

namespace App\Application\Inbox;

use App\Domain\Inbox\MediaProvider;
use App\Models\ChannelConnection;
use App\Models\ChannelCredential;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Support\SimulationOnly;

final class Media
{
    public function __construct(private MediaProvider $provider) {}

    public function load(User $actor, string $id): MessageAttachment
    {
        SimulationOnly::ensure();
        $attachment = MessageAttachment::where('public_id', $id)->firstOrFail();
        $message = ConversationMessage::findOrFail($attachment->conversation_message_id);
        $c = Conversation::findOrFail($message->conversation_id);
        app(ChannelAccess::class)->conversation($actor, $c->public_id);
        if ($attachment->state === 'available') {
            return $attachment;
        }$connection = ChannelConnection::findOrFail($attachment->channel_connection_id);
        $credential = ChannelCredential::findOrFail($connection->channel_credential_id);
        abort_if($credential->revoked_at || ($credential->expires_at && ! $credential->expires_at->isFuture()), 422);
        try {
            $bytes = $this->provider->fetch($attachment->media_id, $connection->graph_version, $credential->access_token);
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            $allowed = ['image/png', 'image/jpeg', 'application/pdf', 'text/plain', 'audio/ogg', 'audio/mpeg', 'video/mp4'];
            abort_unless(in_array($mime, $allowed, true) && $mime === $attachment->mime && strlen($bytes) > 0 && strlen($bytes) <= (int) config('operations.max_media_bytes') && (! $attachment->expected_hash || hash_equals(strtolower($attachment->expected_hash), hash('sha256', $bytes))), 422, 'media_validation_failed');
            $attachment->update(['content' => base64_encode($bytes), 'bytes' => strlen($bytes), 'state' => 'available']);
        } catch (\Throwable) {
            $attachment->update(['state' => 'quarantined', 'content' => null]);
            abort(422, 'media_quarantined');
        }

        return $attachment->refresh();
    }
}
