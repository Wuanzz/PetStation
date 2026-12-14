<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCron
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('cron.secret');
        if (! is_string($secret) || $secret === '') {
            return response()->json(['error' => 'Cron chưa được cấu hình.'], 503)->header('Cache-Control', 'no-store');
        }
        $token = $request->bearerToken();
        if (! is_string($token) || ! hash_equals($secret, $token)) {
            return response()->json(['error' => 'Unauthorized'], 401)->header('Cache-Control', 'no-store');
        }

        return $next($request);
    }
}
