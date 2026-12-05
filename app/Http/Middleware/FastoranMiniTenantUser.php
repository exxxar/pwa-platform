<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class FastoranMiniTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || (int) $user->tenant_id !== (int) app('tenant')->id) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!$user->is_active || $user->blocked_at) {
            $user->currentAccessToken()?->delete();
            return response()->json(['message' => 'Account is inactive or blocked.'], 403);
        }

        // Existing business services use Auth::guard('tenant')->user().
        // Bridge the stateless Sanctum identity into that guard for this request.
        Auth::guard('tenant')->setUser($user);

        return $next($request);
    }
}
