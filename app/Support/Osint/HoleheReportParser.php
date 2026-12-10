<?php

namespace App\Support\Osint;

/**
 * Reads Holehe's text report. [+] is registered, [-] is not, [x] is skipped.
 * The link is the public site, not a private account.
 */
final class HoleheReportParser
{
    /**
     * @return array{
     *     platforms_checked: int,
     *     matches_found: int,
     *     not_found: int,
     *     unchecked: int,
     *     results: list<array{platform: string, status: string, url: ?string}>
     * }
     */
    public function parse(?string $stdout): array
    {
        $rows = [];
        if (! is_string($stdout) || $stdout === '') {
            return $this->emptyReport();
        }

        $text = preg_replace('/\x1b\[[0-9;]*m/', '', $stdout) ?? $stdout;
        if (! preg_match_all('/^\[(\+|x|-)\]\s+(?:Email used:\s*)?([A-Za-z0-9][A-Za-z0-9.-]+\.[A-Za-z]{2,})\s*$/mi', $text, $matches, PREG_SET_ORDER)) {
            return $this->emptyReport();
        }

        $seen = [];
        foreach ($matches as $hit) {
            $domain = strtolower($hit[2]);
            if (isset($seen[$domain])) {
                continue;
            }
            $seen[$domain] = true;

            $status = match ($hit[1]) {
                '+' => 'found',
                '-' => 'not_found',
                default => 'unchecked',
            };
            $url = PublicProfileUrl::normalize('https://'.$domain);
            if ($status === 'found' && $url === null) {
                $status = 'unchecked';
            }

            $rows[] = [
                'platform' => $domain,
                'status' => $status,
                'url' => $status === 'unchecked' ? null : $url,
            ];
        }

        return (new SherlockReportParser())->parse(json_encode($this->asSiteMap($rows)) ?: '');
    }

    /**
     * @param  list<array{platform: string, status: string, url: ?string}>  $rows
     * @return array<string, array{exists: string, url_user: ?string}>
     */
    private function asSiteMap(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $exists = match ($row['status']) {
                'found' => 'yes',
                'not_found' => 'no',
                default => 'unknown',
            };
            $map[$row['platform']] = [
                'exists' => $exists,
                'url_user' => $row['url'],
            ];
        }

        return $map;
    }

    /**
     * @return array{
     *     platforms_checked: int,
     *     matches_found: int,
     *     not_found: int,
     *     unchecked: int,
     *     results: list<array{platform: string, status: string, url: ?string}>
     * }
     */
    private function emptyReport(): array
    {
        return [
            'platforms_checked' => 0,
            'matches_found' => 0,
            'not_found' => 0,
            'unchecked' => 0,
            'results' => [],
        ];
    }
}
