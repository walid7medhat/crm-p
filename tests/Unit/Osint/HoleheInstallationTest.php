<?php

namespace Tests\Unit\Osint;

use App\Support\Osint\HoleheInstallation;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HoleheInstallationTest extends TestCase
{
    private string $binary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->binary = sys_get_temp_dir().'/crm-osint-holehe-'.getmypid();
        file_put_contents($this->binary, "#!/bin/sh\nprintf '%s\\n' 'holehe'\n");
        chmod($this->binary, 0755);
        File::ensureDirectoryExists(storage_path('app/osint'));
    }

    protected function tearDown(): void
    {
        if (is_file($this->binary)) {
            unlink($this->binary);
        }
        parent::tearDown();
    }

    public function test_email_is_one_argument_and_password_recovery_stays_off(): void
    {
        config([
            'osint.binary' => '/tmp/sherlock-not-used',
            'osint.holehe_binary' => $this->binary,
            'osint.python' => '',
        ]);

        $argv = app(HoleheInstallation::class)->argv('name@example.com');

        $this->assertIsArray($argv);
        $this->assertSame($this->binary, $argv[0]);
        $this->assertContains('-NP', $argv);
        $this->assertSame('name@example.com', $argv[array_key_last($argv)]);
        $this->assertNotContains('--csv', $argv);
    }
}
