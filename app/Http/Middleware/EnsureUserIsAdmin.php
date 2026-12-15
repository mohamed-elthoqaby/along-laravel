<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('live/*')) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            return redirect('/login');
        }

        if ($user->role !== 'ADMIN') {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('live/*')) {
                return response()->json(['error' => 'Forbidden: Admin access required'], 403);
            }

            abort(403, 'Forbidden: Admin access required');
        }

        return $next($request);
    }
}
