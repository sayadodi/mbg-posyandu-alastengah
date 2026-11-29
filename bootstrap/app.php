<?php

use App\Http\Middleware\CheckAppMaintenance;
use App\Http\Middleware\EnsureDeveloper;
use App\Http\Middleware\EnsurePosyanduAccess;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));
        $middleware->validateCsrfTokens(except: [
            'api/telegram/backup-webhook',
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->appendToGroup('web', CheckAppMaintenance::class);
        $middleware->alias([
            'super_admin' => EnsureSuperAdmin::class,
            'developer' => EnsureDeveloper::class,
            'posyandu_access' => EnsurePosyanduAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e): void {
            if (! app()->environment('production') && ! config('backup.force_error_alerts', false)) {
                return;
            }
            try {
                app(\App\Services\TelegramBackupBotService::class)->notifyServerError(
                    $e,
                    app()->runningInConsole() ? null : request()
                );
            } catch (\Throwable) {
                // Jangan pernah memicu error sekunder saat melapor ke Telegram
            }
        });
    })->create();
