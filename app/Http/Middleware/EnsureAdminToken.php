<?php

namespace App\Http\Controllers\Api;

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EnsureAdminToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        $ok = is_string($token)
            && DB::table('api_tokens')
                ->where('token', $token)
                ->where('created_at', '>=', now()->subDays(30))
                ->exists();

        abort_unless($ok, 401, 'Unauthorized.');

        return $next($request);
    }
}
