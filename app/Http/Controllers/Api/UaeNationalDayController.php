<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Support\Celebration\UaeNationalDayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UaeNationalDayController extends Controller
{
    public function status(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->statusFor($request->user()),
            'UAE National Day status'
        );
    }

    public function show(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->adminPayload($request->user()),
            'UAE National Day settings'
        );
    }

    public function start(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->start($request->user()),
            'UAE National Day celebration started'
        );
    }

    public function stop(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->stop($request->user()),
            'UAE National Day celebration stopped'
        );
    }

    public function preview(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->beginPreview($request->user()),
            'UAE National Day preview started'
        );
    }

    public function endPreview(Request $request, UaeNationalDayService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->endPreview($request->user()),
            'UAE National Day preview ended'
        );
    }

    public function update(Request $request, UaeNationalDayService $service): JsonResponse
    {
        $data = $request->validate([
            'schedule_enabled' => 'sometimes|boolean',
            'season_start' => ['sometimes', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_string($value) || ! UaeNationalDayService::validMonthDay($value)) {
                    $fail('The '.$attribute.' must be a real month and day in MM-DD form.');
                }
            }],
            'season_end' => ['sometimes', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_string($value) || ! UaeNationalDayService::validMonthDay($value)) {
                    $fail('The '.$attribute.' must be a real month and day in MM-DD form.');
                }
            }],
            'show_flags' => 'sometimes|boolean',
            'show_badge' => 'sometimes|boolean',
            'show_decorations' => 'sometimes|boolean',
            'intensity' => 'sometimes|in:subtle,normal,festive',
            'welcome_message' => 'nullable|string|max:180',
            'follow_schedule' => 'sometimes|boolean',
        ]);

        return ApiResponse::success(
            $service->updateSettings($request->user(), $data),
            'UAE National Day settings saved'
        );
    }
}
