<?php

namespace App\Support\Osint;

/**
 * Turns Sherlock's CSV or JSON report (or the "[+] Site: url" lines) into rows.
 * Counts include every site Sherlock reported. Only public profile URLs are kept.
 */
final class SherlockReportParser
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
    public function parse(?string $json, ?string $stdout = null): array
    {
        $rows = [];
        $decoded = null;

        if (is_string($json) && $this->looksLikeCsv($json)) {
            $rows = $this->fromCsv($json);
        } elseif (is_string($json) && trim($json) !== '') {
            $decoded = json_decode($json, true);
        }

        if (is_array($decoded)) {
            foreach ($this->sites($decoded) as $platform => $data) {
                if (! is_array($data)) {
                    continue;
                }
                $row = $this->row((string) $platform, $data);
                if ($row !== null) {
                    $rows[] = $row;
                }
            }
        }

        if ($rows === [] && is_string($stdout) && $stdout !== '') {
            $rows = $this->fromStdout($stdout);
        }

        return $this->summarize($rows);
    }

    /**
     * @param  array<mixed>  $decoded
     * @return array<string, mixed>
     */
    private function sites(array $decoded): array
    {
        if ($this->looksLikeSiteMap($decoded)) {
            return $decoded;
        }

        $merged = [];
        foreach ($decoded as $value) {
            if (is_array($value) && $this->looksLikeSiteMap($value)) {
                $merged = array_merge($merged, $value);
            }
        }

        return $merged;
    }

    /**
     * @param  array<mixed>  $map
     */
    private function looksLikeSiteMap(array $map): bool
    {
        foreach ($map as $value) {
            if (! is_array($value)) {
                return false;
            }

            return array_key_exists('url_user', $value)
                || array_key_exists('url', $value)
                || array_key_exists('exists', $value)
                || array_key_exists('status', $value);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{platform: string, status: string, url: ?string}|null
     */
    private function row(string $platform, array $data): ?array
    {
        $name = $this->platform($platform);
        if ($name === null) {
            return null;
        }

        $status = $this->status($data);
        $url = PublicProfileUrl::normalize(
            isset($data['url_user']) ? (string) $data['url_user'] : (isset($data['url']) ? (string) $data['url'] : null)
        );

        if ($status === 'found' && $url === null) {
            $status = 'unchecked';
        }

        return [
            'platform' => $name,
            'status' => $status,
            'url' => $status === 'unchecked' ? null : $url,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function status(array $data): string
    {
        $exists = $data['exists'] ?? null;
        if (is_bool($exists)) {
            return $exists ? 'found' : 'not_found';
        }

        $token = strtolower(trim((string) ($exists !== null && $exists !== '' ? $exists : ($data['status'] ?? ''))));

        return match ($token) {
            'yes', 'claimed', 'found', 'true' => 'found',
            'no', 'available', 'not_found', 'false' => 'not_found',
            default => 'unchecked',
        };
    }

    private function platform(string $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
        $name = preg_replace('/[^\p{L}\p{N} ._+&\'()\-]/u', '', $name) ?? '';
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 80) {
            return null;
        }

        return $name;
    }

    /**
     * @return list<array{platform: string, status: string, url: ?string}>
     */
    private function fromStdout(string $stdout): array
    {
        $rows = [];
        if (! preg_match_all('/^\[\+\]\s+([^:\r\n]{1,80}):\s+(https?:\/\/\S+)/m', $stdout, $matches, PREG_SET_ORDER)) {
            return $rows;
        }

        foreach ($matches as $hit) {
            $name = $this->platform($hit[1]);
            $url = PublicProfileUrl::normalize(rtrim($hit[2], '.,)'));
            if ($name === null || $url === null) {
                continue;
            }
            $rows[] = [
                'platform' => $name,
                'status' => 'found',
                'url' => $url,
            ];
        }

        return $rows;
    }

    private function looksLikeCsv(string $report): bool
    {
        $first = strtolower(ltrim(preg_split("/\r\n|\n|\r/", $report, 2)[0] ?? ''));

        return str_starts_with($first, 'username,name,url_main');
    }

    /**
     * @return list<array{platform: string, status: string, url: ?string}>
     */
    private function fromCsv(string $csv): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return $rows;
        }

        fwrite($handle, $csv);
        rewind($handle);

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return $rows;
        }

        $map = array_flip($header);
        if (! isset($map['name'], $map['exists'])) {
            fclose($handle);

            return $rows;
        }

        while (($line = fgetcsv($handle)) !== false) {
            $data = [
                'exists' => (string) ($line[$map['exists']] ?? ''),
                'url_user' => isset($map['url_user']) ? (string) ($line[$map['url_user']] ?? '') : '',
            ];
            $row = $this->row((string) ($line[$map['name']] ?? ''), $data);
            if ($row !== null) {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<array{platform: string, status: string, url: ?string}>  $rows
     * @return array{
     *     platforms_checked: int,
     *     matches_found: int,
     *     not_found: int,
     *     unchecked: int,
     *     results: list<array{platform: string, status: string, url: ?string}>
     * }
     */
    private function summarize(array $rows): array
    {
        $found = 0;
        $missing = 0;
        $unchecked = 0;
        $results = [];

        foreach ($rows as $row) {
            if ($row['status'] === 'found') {
                $found++;
                $results[] = $row;
            } elseif ($row['status'] === 'not_found') {
                $missing++;
                $results[] = $row;
            } else {
                $unchecked++;
            }
        }

        return [
            'platforms_checked' => count($rows),
            'matches_found' => $found,
            'not_found' => $missing,
            'unchecked' => $unchecked,
            'results' => $results,
        ];
    }
}
