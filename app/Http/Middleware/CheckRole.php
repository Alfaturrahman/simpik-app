<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $role
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!Auth::guard('usermanual')->check()) {
            return redirect()->route('login');
        }

        $user = Auth::guard('usermanual')->user();

        if ($user->user_type !== $role) {
            // Redirect to appropriate dashboard based on actual role
            if ($user->user_type === 'penjual') {
                return redirect()->route('penjual.dashboard')->with('error', 'Unauthorized access');
            } else {
                return redirect()->route('penitip.daftar_toko')->with('error', 'Unauthorized access');
            }
        }

        return $next($request);
    }
}
