<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session of a user deactivated after they logged in. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account is inactive. Contact an administrator.',
                    'data' => null,
                    'errors' => null,
                ], 403);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
