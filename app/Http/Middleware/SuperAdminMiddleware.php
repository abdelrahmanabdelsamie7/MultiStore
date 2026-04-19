<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SuperAdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        Log::info('SuperAdminMiddleware called');

        $user = $request->user();

        Log::info('User from request:', ['user' => $user ? $user->id : 'null']);

        if (!$user) {
            Log::error('No authenticated user found');
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Please login first.'
            ], 401);
        }

        if (!$user->is_super_admin) {
            Log::error('User is not super admin', ['user_id' => $user->id]);
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Super admin access required.'
            ], 403);
        }

        Log::info('Super admin access granted', ['user_id' => $user->id]);

        return $next($request);
    }
}
