<?php

namespace Tests\Unit\Osint;

use App\Support\Osint\HoleheReportParser;
use App\Support\Osint\OsintEmail;
use PHPUnit\Framework\TestCase;

class HoleheReportParserTest extends TestCase
{
    public function test_parses_registered_and_missing_sites(): void
    {
        $stdout = "[+] twitter.com\n[-] instagram.com\n[x] github.com\n";
        $report = (new HoleheReportParser())->parse($stdout);

        $this->assertSame(3, $report['platforms_checked']);
        $this->assertSame(1, $report['matches_found']);
        $this->assertSame(1, $report['not_found']);
        $this->assertSame(1, $report['unchecked']);
        $this->assertSame('twitter.com', $report['results'][0]['platform']);
        $this->assertSame('https://twitter.com', $report['results'][0]['url']);
        $this->assertSame('found', $report['results'][0]['status']);
    }

    public function test_email_must_be_one_plain_address(): void
    {
        $this->assertTrue(OsintEmail::isValid('name@example.com'));
        $this->assertFalse(OsintEmail::isValid('name@example.com;id'));
        $this->assertFalse(OsintEmail::isValid('-a@example.com'));
        $this->assertFalse(OsintEmail::isValid('not-an-email'));
    }
}
