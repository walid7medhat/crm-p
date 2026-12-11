<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\AiIntelligence\AskAltChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AskAltController extends Controller
{
    public function index(Request $request, AskAltChat $chat): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        return ApiResponse::success([
            'messages' => $chat->history($request->user()->id),
            'owner_welcome' => $chat->isOwnerAccount($request->user()),
        ]);
    }

    public function store(Request $request, AskAltChat $chat): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $message = trim((string) $request->input('message', ''));
        if ($message === '' || mb_strlen($message) > 2000) {
            return ApiResponse::error('Write a question of up to 2000 characters.', 422);
        }

        $result = $chat->ask($request->user()->id, $message);

        return ApiResponse::success($result);
    }

    public function destroy(Request $request, AskAltChat $chat): JsonResponse
    {
        if ($denied = $this->denied($request)) {
            return $denied;
        }

        $chat->clear($request->user()->id);

        return ApiResponse::success(['messages' => []]);
    }

    private function denied(Request $request): ?JsonResponse
    {
        if ($request->user()?->hasRole('super_admin')) {
            return null;
        }

        return ApiResponse::error('Forbidden.', 403);
    }
}
