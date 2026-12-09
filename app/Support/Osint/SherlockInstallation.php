<?php

namespace App\Support\Osint;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Locates the Sherlock CLI. User input never becomes part of the command
 * except as one validated username argument.
 */
final class SherlockInstallation
{
    public function isAvailable(): bool
    {
        $prefix = $this->commandPrefix();
        if ($prefix === null) {
            return false;
        }

        $cached = Cache::get('osint.sherlock.available');
        if (is_bool($cached)) {
            return $cached;
        }

        $ok = $this->probe($prefix);
        Cache::put('osint.sherlock.available', $ok, $ok ? now()->addMinutes(10) : now()->addSeconds(30));

        return $ok;
    }

    /**
     * Sherlock 0.16 writes a CSV when given --csv and --folderoutput.
     * --json on that release loads site data, so it is never passed.
     *
     * @return list<string>|null
     */
    public function argv(string $username, string $outputDirectory, int $siteTimeout): ?array
    {
        OsintUsername::assert($username);
        $this->assertOutputDirectory($outputDirectory);

        $prefix = $this->commandPrefix();
        if ($prefix === null) {
            return null;
        }

        $siteTimeout = max(1, min(30, $siteTimeout));

        return [
            ...$prefix,
            $username,
            '--folderoutput',
            $outputDirectory,
            '--csv',
            '--print-all',
            '--timeout',
            (string) $siteTimeout,
            '--no-color',
        ];
    }

    /**
     * @return list<string>|null
     */
    private function commandPrefix(): ?array
    {
        $binary = $this->resolveBinary((string) config('osint.binary', 'sherlock'));
        if ($binary !== null) {
            return [$binary];
        }

        $python = $this->resolveBinary((string) config('osint.python', 'python3'));
        if ($python !== null) {
            return [$python, '-m', 'sherlock_project'];
        }

        return null;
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

    private function assertOutputDirectory(string $outputDirectory): void
    {
        $root = storage_path('app/osint');
        $realRoot = realpath($root);
        $dir = realpath($outputDirectory);

        if ($realRoot === false || $dir === false || ($dir !== $realRoot && ! str_starts_with($dir, $realRoot.DIRECTORY_SEPARATOR))) {
            throw new \InvalidArgumentException('Invalid output path.');
        }
        if (str_contains($outputDirectory, '..')) {
            throw new \InvalidArgumentException('Invalid output path.');
        }
    }

    /**
     * @param  list<string>  $prefix
     */
    private function probe(array $prefix): bool
    {
        $process = new Process([...$prefix, '--version']);
        $process->setTimeout(8);

        try {
            $process->run();
        } catch (\Throwable $e) {
            Log::info('osint.sherlock.unavailable', ['reason' => 'probe']);

            return false;
        }

        if (! $process->isSuccessful()) {
            Log::info('osint.sherlock.unavailable', ['reason' => 'probe']);

            return false;
        }

        $out = strtolower($process->getOutput().$process->getErrorOutput());

        return str_contains($out, 'sherlock');
    }
}
