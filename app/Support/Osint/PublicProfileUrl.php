<?php

namespace App\Support\Osint;

/**
 * Keep only public http(s) profile URLs. Private hosts, credentials, and
 * non-web schemes are dropped before anything is stored or shown.
 */
final class PublicProfileUrl
{
    public static function normalize(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);
        if ($url === '' || strlen($url) > 500) {
            return null;
        }
        if (preg_match('/[\s\x00-\x1F\\\\]/', $url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || ! self::isPublicHost($host)) {
            return null;
        }

        return $url;
    }

    private static function isPublicHost(string $host): bool
    {
        if ($host === 'localhost' || $host === '0.0.0.0' || str_ends_with($host, '.localhost')) {
            return false;
        }
        if (str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.home')) {
            return false;
        }

        $ip = $host;
        if (str_starts_with($ip, '[') && str_ends_with($ip, ']')) {
            $ip = substr($ip, 1, -1);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return (bool) preg_match('/^[a-z0-9.-]+$/', $host);
    }
}
