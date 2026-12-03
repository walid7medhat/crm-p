<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Support\OwnerPulse\OwnerPulseAccess;
use Closure;
use Illuminate\Http\Request;

class EnsureOwnerPulseAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (! OwnerPulseAccess::allows($request->user())) {
            return ApiResponse::error('You are not authorized to view this update', 403);
        }

        return $next($request);
    }
}
