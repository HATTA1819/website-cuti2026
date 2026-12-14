<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // If no specific roles supplied, allow authenticated
        if (empty($roles)) {
            return $next($request);
        }

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // Strict role separation:
        // Pegawai is strictly redirected to Employee Portal
        if ($user->role === 'pegawai') {
            return redirect()->route('portal.dashboard')
                ->with('error', 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman Internal Bank.');
        }

        // Admin 1 attempting to access Super Admin section
        return redirect()->route('admin.dashboard')
            ->with('error', 'Akses ditolak. Halaman tersebut khusus untuk Super Admin.');
    }
}
