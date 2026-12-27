<?php

namespace App\Support;

final class ErpEndpoint
{
    public static function url(string $base, string $path): string
    {
        $p = parse_url($base);
        $host = is_array($p) ? ($p['host'] ?? '') : '';
        abort_unless(is_array($p) && ($p['scheme'] ?? null) === 'https' && preg_match('/^[a-z0-9](?:[a-z0-9.\-]*[a-z0-9])?$/Di', $host) && str_contains($host, '.') && ! filter_var($host, FILTER_VALIDATE_IP) && ! isset($p['user'],$p['pass']) && ! isset($p['query']) && ! isset($p['fragment']) && ! isset($p['port']) && in_array($p['path'] ?? '', ['', '/'], true), 422, 'invalid_erp_endpoint');

        return 'https://'.$host.$path;
    }
}
