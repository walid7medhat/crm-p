<?php

namespace Tests\Unit\Osint;

use App\Support\Osint\PublicProfileUrl;
use App\Support\Osint\SherlockReportParser;
use PHPUnit\Framework\TestCase;

class SherlockReportParserTest extends TestCase
{
    public function test_parses_site_map_and_drops_private_urls(): void
    {
        $json = json_encode([
            'GitHub' => [
                'url_user' => 'https://github.com/walidmedhat',
                'exists' => 'yes',
            ],
            'Twitter' => [
                'url_user' => 'https://twitter.com/walidmedhat',
                'exists' => 'no',
            ],
            'Local' => [
                'url_user' => 'http://127.0.0.1/secret',
                'exists' => 'yes',
            ],
            'Creds' => [
                'url_user' => 'https://user:pass@example.com/walidmedhat',
                'status' => 'Claimed',
            ],
            'Unknown' => [
                'url_user' => 'https://example.com/walidmedhat',
                'exists' => 'waf',
            ],
        ]);

        $report = (new SherlockReportParser())->parse($json);

        $this->assertSame(5, $report['platforms_checked']);
        $this->assertSame(1, $report['matches_found']);
        $this->assertSame(1, $report['not_found']);
        $this->assertSame(3, $report['unchecked']);
        $this->assertSame('GitHub', $report['results'][0]['platform']);
        $this->assertSame('found', $report['results'][0]['status']);
        $this->assertSame('https://github.com/walidmedhat', $report['results'][0]['url']);
    }

    public function test_unwraps_username_key_and_reads_stdout_when_json_is_empty(): void
    {
        $json = json_encode([
            'walidmedhat' => [
                'Instagram' => [
                    'url_user' => 'https://instagram.com/walidmedhat',
                    'exists' => 'claimed',
                ],
            ],
        ]);

        $report = (new SherlockReportParser())->parse($json);
        $this->assertSame(1, $report['matches_found']);
        $this->assertSame('Instagram', $report['results'][0]['platform']);

        $stdout = "[+] GitHub: https://github.com/walidmedhat\n[-] Missing: https://example.com/nope\n";
        $fromOut = (new SherlockReportParser())->parse('', $stdout);
        $this->assertSame(1, $fromOut['matches_found']);
        $this->assertSame('https://github.com/walidmedhat', $fromOut['results'][0]['url']);
    }

    public function test_parses_sherlock_csv_claimed_and_available(): void
    {
        $csv = implode("\n", [
            'username,name,url_main,url_user,exists,http_status,response_time_s',
            'walidmedhat,GitHub,https://github.com/,https://github.com/walidmedhat,Claimed,200,0.4',
            'walidmedhat,Twitter,https://twitter.com/,https://twitter.com/walidmedhat,Available,404,0.2',
            'walidmedhat,Local,http://127.0.0.1/,http://127.0.0.1/walidmedhat,Claimed,200,0.1',
        ]);

        $report = (new SherlockReportParser())->parse($csv);

        $this->assertSame(3, $report['platforms_checked']);
        $this->assertSame(1, $report['matches_found']);
        $this->assertSame(1, $report['not_found']);
        $this->assertSame(1, $report['unchecked']);
        $this->assertSame('https://github.com/walidmedhat', $report['results'][0]['url']);
    }

    public function test_public_url_rejects_non_web_and_private_hosts(): void
    {
        $this->assertNull(PublicProfileUrl::normalize('file:///etc/passwd'));
        $this->assertNull(PublicProfileUrl::normalize('javascript:alert(1)'));
        $this->assertNull(PublicProfileUrl::normalize('http://localhost/user'));
        $this->assertNull(PublicProfileUrl::normalize('http://10.0.0.5/user'));
        $this->assertNull(PublicProfileUrl::normalize('https://user:pass@github.com/walidmedhat'));
        $this->assertSame(
            'https://github.com/walidmedhat',
            PublicProfileUrl::normalize('https://github.com/walidmedhat')
        );
    }
}
