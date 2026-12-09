<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Osint\StoreOsintSearchRequest;
use App\Jobs\RunOsintSearchJob;
use App\Models\OsintSearch;
use App\Support\Brand\BrandIsolation;
use App\Support\Osint\SherlockInstallation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OsintSearchController extends Controller
{
    public function availability(Request $request, SherlockInstallation $installation): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $installed = $installation->isAvailable();

        return ApiResponse::success([
            'installed' => $installed,
            'message' => $installed ? null : 'Sherlock is not installed on this server.',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $user = $request->user();
        $this->expireStale($user->id);

        $query = OsintSearch::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(15);

        BrandIsolation::constrain($query, 'osint_searches');

        return ApiResponse::success([
            'searches' => $query->get()->map(fn (OsintSearch $search) => $search->toSummaryArray())->values(),
            'disclaimer' => OsintSearch::DISCLAIMER,
        ]);
    }

    public function store(StoreOsintSearchRequest $request, SherlockInstallation $installation): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $user = $request->user();
        $username = (string) $request->validated('username');
        $this->expireStale($user->id);

        if (! $installation->isAvailable()) {
            activity('osint')
                ->causedBy($user)
                ->withProperties(['username' => $username, 'outcome' => 'unavailable'])
                ->log('osint.search.rejected');

            return ApiResponse::error('Sherlock is not installed on this server.', 503);
        }

        $lock = Cache::lock('osint-start:'.$user->id, 10);
        if (! $lock->get()) {
            return ApiResponse::error('A search is already starting.', 409);
        }

        try {
            $active = OsintSearch::query()
                ->where('user_id', $user->id)
                ->whereIn('status', ['queued', 'running']);
            BrandIsolation::constrain($active, 'osint_searches');

            if ($active->exists()) {
                return ApiResponse::error('A search is already running. Wait for it to finish.', 409);
            }

            $search = OsintSearch::query()->create([
                'user_id' => $user->id,
                'username' => $username,
                'status' => 'queued',
            ]);

            activity('osint')
                ->causedBy($user)
                ->performedOn($search)
                ->withProperties([
                    'username' => $username,
                    'search_id' => $search->id,
                ])
                ->log('osint.search.requested');

            RunOsintSearchJob::dispatch($search->id);
        } finally {
            $lock->release();
        }

        $search->refresh();

        return ApiResponse::success($search->toApiArray(), 'Search queued.', 202);
    }

    public function show(Request $request, int $osintSearch): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $user = $request->user();
        $this->expireStale($user->id);

        $query = OsintSearch::query()
            ->whereKey($osintSearch)
            ->where('user_id', $user->id)
            ->with('results');
        BrandIsolation::constrain($query, 'osint_searches');

        $search = $query->first();
        if ($search === null) {
            return ApiResponse::error('Search not found.', 404);
        }

        return ApiResponse::success($search->toApiArray());
    }

    private function denied(Request $request): ?JsonResponse
    {
        if ($request->user()?->hasRole('super_admin')) {
            return null;
        }

        return ApiResponse::error('Forbidden.', 403);
    }

    private function expireStale(int $userId): void
    {
        $seconds = max(60, (int) config('osint.stale_seconds'));

        OsintSearch::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['queued', 'running'])
            ->where('updated_at', '<', now()->subSeconds($seconds))
            ->update([
                'status' => 'failed',
                'error_message' => 'The search timed out or the queue worker did not finish it.',
                'finished_at' => now(),
            ]);
    }
}
