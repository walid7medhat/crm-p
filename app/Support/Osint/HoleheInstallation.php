<?php

namespace App\Support\Osint;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Locates Holehe. The email is one argv element. Password-recovery checks
 * are always disabled, so the search does not email the address.
 */
final class HoleheInstallation
{
    public function isAvailable(): bool
    {
        $prefix = $this->commandPrefix();
        if ($prefix === null) {
            return false;
        }

        $cached = Cache::get('osint.holehe.available');
        if (is_bool($cached)) {
            return $cached;
        }

        $ok = $this->probe($prefix);
        Cache::put('osint.holehe.available', $ok, $ok ? now()->addMinutes(10) : now()->addSeconds(30));

        return $ok;
    }

    /**
     * @return list<string>|null
     */
    public function argv(string $email): ?array
    {
        OsintEmail::assert($email);

        $prefix = $this->commandPrefix();
        if ($prefix === null) {
            return null;
        }

        return [
            ...$prefix,
            '--no-color',
            '--no-clear',
            '-NP',
            $email,
        ];
    }

    /**
     * @return list<string>|null
     */
    private function commandPrefix(): ?array
    {
        $sibling = $this->siblingOfSherlock();
        if ($sibling !== null) {
            return [$sibling];
        }

        $binary = $this->resolveBinary((string) config('osint.holehe_binary', 'holehe'));
        if ($binary !== null) {
            return [$binary];
        }

        $python = $this->resolveBinary((string) config('osint.python', 'python3'));
        if ($python !== null) {
            return [$python, '-m', 'holehe'];
        }

        return null;
    }

    private function siblingOfSherlock(): ?string
    {
        $sherlock = trim((string) config('osint.binary', ''));
        if ($sherlock === '' || ! str_contains($sherlock, '/') || str_contains($sherlock, '..')) {
            return null;
        }

        $holehe = dirname($sherlock).DIRECTORY_SEPARATOR.'holehe';

        return is_executable($holehe) ? $holehe : null;
    }

    private function resolveBinary(string $name): ?string
    {
        $name = trim($name);
        if ($name === '' || ! preg_match('#^[A-Za-z0-9_./+-]+$#', $name) || str_contains($name, '..')) {
            return null;
        }

        if (str_contains($name, '/')) {
            return is_executable($name) ? $name : null;
        }

        $found = (new ExecutableFinder())->find($name);

        return is_string($found) && $found !== '' ? $found : null;
    }

    /**
     * @param  list<string>  $prefix
     */
    private function probe(array $prefix): bool
    {
        $process = new Process([...$prefix, '--help']);
        $process->setTimeout(8);

        try {
            $process->run();
        } catch (\Throwable) {
            Log::info('osint.holehe.unavailable', ['reason' => 'probe']);

            return false;
        }

        $out = strtolower($process->getOutput().$process->getErrorOutput());

        return str_contains($out, 'holehe') || str_contains($out, 'no-password-recovery');
    }
}
