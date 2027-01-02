<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WorkspaceAccess
{
    public function handle(Request $request, Closure $next, ?string $permission = null)
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || $request->session()->get('access_version') !== $user->access_version) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) return response()->json(['message'=>'Sign in again; your session or access changed.'], 401);
            return redirect('/login')->withErrors(['email'=>'Please sign in again. Your access may have changed.']);
        }
        if ($permission) $user->requirePermission($permission);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        return $response;
    }
}
