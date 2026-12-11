<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAiIntelligenceEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('ai_intelligence.enabled')) {
            return ApiResponse::error('AI Intelligence is disabled.', 404);
        }

        return $next($request);
    }
};
