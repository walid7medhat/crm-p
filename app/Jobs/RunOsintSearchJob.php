<?php

namespace App\Jobs;

use App\Models\OsintSearch;
use App\Models\OsintSearchResult;
use App\Support\Osint\HoleheInstallation;
use App\Support\Osint\HoleheReportParser;
use App\Support\Osint\SherlockInstallation;
use App\Support\Osint\SherlockReportParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Runs `sherlock <username>` on the server. The username is one argv element.
 */
class RunOsintSearchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 40;

    public int $maxExceptions = 1;

    public int $timeout;

    public function __construct(public int $searchId)
    {
        $this->timeout = (int) config('osint.process_timeout') + 45;
    }

    public function handle(
        SherlockInstallation $sherlock,
        HoleheInstallation $holehe,
        SherlockReportParser $sherlockParser,
        HoleheReportParser $holeheParser,
    ): void
    {
        $search = $this->claim();
        if ($search === null) {
            return;
        }

        $lock = Cache::lock('osint:sherlock', (int) config('osint.process_timeout') + 30);
        if (! $lock->get()) {
            $search->forceFill(['status' => 'queued'])->save();
            $this->release(20);

            return;
        }

        $dir = null;

        try {
            $root = storage_path('app/osint');
            if (! is_dir($root) && ! mkdir($root, 0750, true) && ! is_dir($root)) {
                $this->finishFailed($search, 'failed');

                return;
            }

            $dir = $root.'/'.Str::uuid()->toString();
            if (! mkdir($dir, 0750, true) && ! is_dir($dir)) {
                $this->finishFailed($search, 'failed');

                return;
            }

            $isEmail = ($search->query_type ?: 'username') === 'email';
            $argv = $isEmail
                ? $holehe->argv($search->username)
                : $sherlock->argv($search->username, $dir, (int) config('osint.site_timeout'));

            if ($argv === null) {
                $this->finishFailed($search, 'missing');

                return;
            }

            $process = new Process($argv);
            $process->setTimeout((float) config('osint.process_timeout'));
            $process->setWorkingDirectory($dir);

            try {
                $process->run();
            } catch (ProcessTimedOutException) {
                $this->finishFailed($search, 'timeout');

                return;
            }

            if ($isEmail) {
                $report = $holeheParser->parse($process->getOutput());
            } else {
                $csvPath = $dir.'/'.$search->username.'.csv';
                $csv = is_file($csvPath) ? file_get_contents($csvPath) : null;
                $report = $sherlockParser->parse(is_string($csv) ? $csv : null, $process->getOutput());
            }

            if (! $process->isSuccessful() && $report['platforms_checked'] === 0) {
                Log::warning('osint.sherlock.failed', [
                    'search_id' => $search->id,
                    'exit_code' => $process->getExitCode(),
                ]);
                $this->finishFailed($search, $this->kindFromOutput($process->getErrorOutput()));

                return;
            }

            $this->storeReport($search, $report);
        } catch (\Throwable $e) {
            Log::warning('osint.sherlock.exception', [
                'search_id' => $search->id,
                'error' => $e->getMessage(),
            ]);
            $this->finishFailed($search, 'failed');
        } finally {
            if (is_string($dir) && is_dir($dir)) {
                foreach (glob($dir.'/*') ?: [] as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
                @rmdir($dir);
            }
            $lock->release();
        }
    }

    public function failed(?\Throwable $e): void
    {
        Log::warning('osint.job.failed', [
            'search_id' => $this->searchId,
            'error' => $e?->getMessage(),
        ]);

        OsintSearch::query()
            ->whereKey($this->searchId)
            ->whereIn('status', ['queued', 'running'])
            ->update([
                'status' => 'failed',
                'error_message' => 'The search could not be completed.',
                'finished_at' => now(),
            ]);
    }

    private function claim(): ?OsintSearch
    {
        return DB::transaction(function () {
            $search = OsintSearch::query()->whereKey($this->searchId)->lockForUpdate()->first();
            if ($search === null) {
                return null;
            }
            if (in_array($search->status, ['completed', 'failed'], true)) {
                return null;
            }

            $freshRunning = $search->status === 'running'
                && $search->started_at
                && $search->started_at->gt(now()->subSeconds((int) config('osint.process_timeout') + 60));

            if ($freshRunning) {
                return null;
            }

            $search->status = 'running';
            $search->started_at = $search->started_at ?: now();
            $search->error_message = null;
            $search->save();

            return $search;
        });
    }

    /**
     * @param  array{
     *     platforms_checked: int,
     *     matches_found: int,
     *     not_found: int,
     *     unchecked: int,
     *     results: list<array{platform: string, status: string, url: ?string}>
     * }  $report
     */
    private function storeReport(OsintSearch $search, array $report): void
    {
        $cap = max(1, (int) config('osint.max_results', 600));
        $found = array_values(array_filter($report['results'], fn ($row) => $row['status'] === 'found'));
        $missing = array_values(array_filter($report['results'], fn ($row) => $row['status'] === 'not_found'));
        $rows = array_slice([...$found, ...$missing], 0, $cap);

        DB::transaction(function () use ($search, $report, $rows) {
            OsintSearchResult::query()->where('osint_search_id', $search->id)->delete();

            $now = now();
            foreach (array_chunk($rows, 100) as $chunk) {
                OsintSearchResult::query()->insert(array_map(fn ($row) => [
                    'osint_search_id' => $search->id,
                    'platform' => $row['platform'],
                    'status' => $row['status'],
                    'profile_url' => $row['url'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));
            }

            $search->forceFill([
                'status' => 'completed',
                'platforms_checked' => $report['platforms_checked'],
                'matches_found' => $report['matches_found'],
                'not_found' => $report['not_found'],
                'unchecked' => $report['unchecked'],
                'error_message' => null,
                'finished_at' => $now,
            ])->save();
        });

        $actor = $search->user;
        $logger = activity('osint')->performedOn($search)->withProperties([
            'username' => $search->username,
            'query_type' => $search->query_type ?: 'username',
            'platforms_checked' => $report['platforms_checked'],
            'matches_found' => $report['matches_found'],
        ]);
        if ($actor) {
            $logger->causedBy($actor);
        }
        $logger->log('osint.search.completed');
    }

    private function finishFailed(OsintSearch $search, string $kind): void
    {
        $search->forceFill([
            'status' => 'failed',
            'error_message' => self::message($kind, $search),
            'finished_at' => now(),
        ])->save();

        $actor = $search->user;
        $logger = activity('osint')->performedOn($search)->withProperties([
            'username' => $search->username,
            'query_type' => $search->query_type ?: 'username',
            'outcome' => $kind,
        ]);
        if ($actor) {
            $logger->causedBy($actor);
        }
        $logger->log('osint.search.failed');
    }

    private function kindFromOutput(string $stderr): string
    {
        $lower = strtolower($stderr);
        if (
            str_contains($lower, 'no module named sherlock')
            || str_contains($lower, 'no module named holehe')
            || str_contains($lower, 'no such file')
            || str_contains($lower, 'command not found')
        ) {
            return 'missing';
        }

        return 'failed';
    }

    private static function message(string $kind, OsintSearch $search): string
    {
        $tool = ($search->query_type ?: 'username') === 'email' ? 'Holehe' : 'Sherlock';

        return match ($kind) {
            'missing' => $tool.' is not installed on this server.',
            'timeout' => 'The search took too long and was stopped.',
            default => 'The search could not be completed.',
        };
    }
}
