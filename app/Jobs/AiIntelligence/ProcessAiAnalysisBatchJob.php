<?php

namespace App\Jobs\AiIntelligence;

use App\Models\AiAnalysisRun;
use App\Services\AiIntelligence\AnalysisBatchProcessor;
use App\Support\Brand\Concerns\BrandAwareJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ProcessAiAnalysisBatchJob implements ShouldQueue
{
    use BrandAwareJob;
    use Queueable;

    public int $tries = 5;

    public int $timeout = 55;

    public function __construct(public int $runId)
    {
        $this->initializeBrandContext();
        $this->onQueue((string) config('ai_intelligence.queue', 'ai-intelligence'));
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [15, 30, 60];
    }

    public function handle(AnalysisBatchProcessor $processor): void
    {
        $this->runWithBrandContext(function () use ($processor) {
            $slot = Cache::lock('ai-intelligence-active:'.$this->brandKey, 50);
            if (! $slot->get()) {
                $this->release(20);

                return;
            }

            $lock = Cache::lock('ai-intelligence-run:'.$this->runId, 50);
            if (! $lock->get()) {
                $slot->release();
                $this->release(15);

                return;
            }

            $continue = false;

            try {
                $guard = 0;
                do {
                    $run = AiAnalysisRun::query()->find($this->runId);
                    if (! $run || ! $run->isOpen()) {
                        $continue = false;
                        break;
                    }

                    $continue = $processor->process($run);
                    $guard++;
                } while ($continue && config('queue.default') === 'sync' && $guard < 5000);
            } catch (RuntimeException $exception) {
                $code = (int) $exception->getCode();
                if ($code === 429 || $code >= 500) {
                    Log::warning('ai_intelligence.batch.retry', [
                        'run_id' => $this->runId,
                        'code' => $code,
                    ]);
                    $this->release($code === 429 ? 30 : 20);

                    return;
                }

                throw $exception;
            } finally {
                $lock->release();
                $slot->release();
            }

            if ($continue && config('queue.default') !== 'sync') {
                self::dispatch($this->runId);
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $run = AiAnalysisRun::query()->find($this->runId);
        if (! $run || ! $run->isOpen()) {
            return;
        }

        $run->forceFill([
            'status' => 'failed',
            'open_dedupe_key' => null,
            'error_message' => mb_substr($exception?->getMessage() ?: 'Analysis failed.', 0, 500),
            'finished_at' => now(),
        ])->save();

        Log::error('ai_intelligence.batch.failed', [
            'run_id' => $this->runId,
        ]);
    }
}
