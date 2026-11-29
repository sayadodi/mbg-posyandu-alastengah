<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePosyanduAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->canAccessPosyanduData()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Mode Pantau Sistem Developer aktif. Buka izin akses penuh terlebih dahulu di Panel Developer.',
                ], 403);
            }

            return redirect()
                ->route('dev.monitor')
                ->with('info', 'Mode Pantau Sistem aktif — data Posyandu disembunyikan. Klik "Buka Semua Akses" di Panel Developer bila perlu mengakses data Posyandu.');
        }

        return $next($request);
    }
}
