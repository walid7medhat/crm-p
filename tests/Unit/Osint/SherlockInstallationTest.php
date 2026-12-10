<?php

namespace Tests\Unit\Osint;

use App\Support\Osint\OsintUsername;
use App\Support\Osint\SherlockInstallation;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SherlockInstallationTest extends TestCase
{
    private string $binary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->binary = sys_get_temp_dir().'/crm-osint-sherlock-'.getmypid();
        file_put_contents($this->binary, "#!/bin/sh\nprintf '%s\\n' 'sherlock 1.0.0'\n");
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

    public function test_argv_is_a_fixed_argument_list(): void
    {
        config([
            'osint.binary' => $this->binary,
            'osint.python' => '',
        ]);

        $dir = storage_path('app/osint');
        $argv = app(SherlockInstallation::class)->argv('walidmedhat', $dir, 8);

        $this->assertIsArray($argv);
        $this->assertSame($this->binary, $argv[0]);
        $this->assertSame('walidmedhat', $argv[1]);
        $this->assertSame('--folderoutput', $argv[2]);
        $this->assertSame($dir, $argv[3]);
        $this->assertContains('--csv', $argv);
        $this->assertContains('--print-all', $argv);
        $this->assertNotContains('--json', $argv);
        $this->assertNotContains('--proxy', $argv);
        $this->assertNotContains('walidmedhat; id', $argv);
        $this->assertFalse(OsintUsername::isValid('walidmedhat; id'));
        $this->assertFalse(OsintUsername::isValid('-help'));
    }

    public function test_rejects_a_binary_name_with_shell_characters(): void
    {
        config([
            'osint.binary' => 'sherlock;id',
            'osint.python' => '',
        ]);

        $dir = storage_path('app/osint');
        $this->assertNull(app(SherlockInstallation::class)->argv('walidmedhat', $dir, 8));
    }
}
