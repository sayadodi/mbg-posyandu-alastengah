<?php

namespace App\Http\Middleware;

use App\Services\MaintenanceModeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAppMaintenance
{
    public function __construct(
        private readonly MaintenanceModeService $maintenance,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $state = $this->maintenance->getState();
        if (! $state['enabled']) {
            return $next($request);
        }

        // Jalur inti agar Developer, login, dan Bot Telegram tidak pernah terkunci
        if (
            $request->is('login')
            || $request->is('logout')
            || $request->is('dev')
            || $request->is('dev/*')
            || $request->is('session/keep-alive')
            || $request->is('api/telegram/backup-webhook')
        ) {
            return $next($request);
        }

        // Developer yang sudah login tetap bebas mengakses aplikasi untuk mengecek perbaikan
        if ($request->user()?->isDeveloper()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => false,
                'maintenance' => true,
                'message' => $state['message'],
                'eta' => $state['eta'],
            ], 503, [
                'Retry-After' => '300',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        return response()
            ->view('errors.503', ['maintenanceState' => $state], 503)
            ->header('Retry-After', '300')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
