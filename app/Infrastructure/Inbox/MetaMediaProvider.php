<?php

namespace App\Infrastructure\Inbox;

use App\Domain\Inbox\MediaProvider;
use App\Support\SimulationOnly;
use Illuminate\Support\Facades\Http;

final class MetaMediaProvider implements MediaProvider
{
    public function fetch(string $mediaId, string $version, #[\SensitiveParameter] string $token): string
    {
        SimulationOnly::ensure();
        abort_unless(preg_match('/^[0-9]{1,64}$/D', $mediaId) && preg_match('/^v[0-9]+\.[0-9]+$/D', $version), 422);
        $factory = fn () => Http::withToken($token)->connectTimeout(3)->timeout(10)->withoutRedirecting();
        $meta = $factory()->get('https://graph.facebook.com/'.$version.'/'.$mediaId);
        abort_unless($meta->successful(), 503, 'media_unavailable');
        $url = $meta->json('url');
        $p = is_string($url) ? parse_url($url) : false;
        abort_unless(is_array($p) && ($p['scheme'] ?? null) === 'https' && ($p['host'] ?? null) === 'lookaside.fbsbx.com' && ! isset($p['user']) && ! isset($p['pass']) && ! isset($p['port']) && ! isset($p['fragment']) && str_starts_with($p['path'] ?? '', '/whatsapp_business/attachments/'), 422, 'untrusted_media_url');
        abort_if((int) $meta->json('file_size', 0) > (int) config('operations.max_media_bytes'), 413);
        $response = $factory()->get($url);
        abort_unless($response->successful() && strlen($response->body()) <= (int) config('operations.max_media_bytes'), 422, 'invalid_media');

        return $response->body();
    }
}
