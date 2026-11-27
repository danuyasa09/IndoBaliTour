<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($request->routeIs('admin.finance.*')) {
                abort_unless($user->canManageFinance(), 403, 'Anda tidak memiliki akses ke keuangan.');
                return $next($request);
            }
            if ($user->accessRole() === 'finance' && $request->routeIs('admin.dashboard')) {
                return redirect()->route('admin.finance.general');
            }
            abort_unless($user->canManageContent(), 403, 'Anda tidak memiliki akses ke halaman ini.');
            return $next($request);
        }

        // If not admin, return 403 or redirect
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        return abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}
