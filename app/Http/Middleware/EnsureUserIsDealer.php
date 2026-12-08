<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsDealer
{
    /**
     * Handle an incoming request.
     * Ensure the user is authenticated and has the 'Showroom / Dealer' role.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Silakan masuk terlebih dahulu dengan akun Showroom / Dealer untuk mengelola data mobil.',
                ], 401);
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Silakan masuk terlebih dahulu dengan akun Showroom / Dealer untuk menambah atau mengelola data mobil.');
        }

        if (! Auth::user()->isDealer()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak: Akun Anda ('.Auth::user()->role.') tidak memiliki izin untuk mengelola data mobil. Fitur ini khusus untuk peran Showroom / Dealer.',
                ], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', 'Akses ditolak: Akun Anda ('.Auth::user()->role.') tidak memiliki wewenang untuk menambah atau mengelola data mobil. Fitur ini khusus untuk peran Showroom / Dealer.');
        }

        return $next($request);
    }
}
