<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     * Ensure the user is authenticated and has the 'Admin' role.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Silakan masuk terlebih dahulu dengan akun Admin CarCheck.',
                ], 401);
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Silakan masuk terlebih dahulu dengan akun Admin untuk mengakses menu manajemen pengguna.');
        }

        if (! Auth::user()->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak: Akun Anda ('.Auth::user()->role.') tidak memiliki izin untuk mengakses menu Admin.',
                ], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', 'Akses ditolak: Akun Anda ('.Auth::user()->role.') tidak memiliki wewenang untuk mengakses menu Admin.');
        }

        return $next($request);
    }
}
