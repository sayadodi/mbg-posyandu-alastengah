<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\MaintenanceModeService;
use App\Services\TelegramBackupBotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DeveloperMonitorController extends Controller
{
    public function index(
        Request $request,
        DatabaseBackupService $backupService,
        TelegramBackupBotService $bot,
        MaintenanceModeService $maintenance
    ) {
        $health = $this->collectSystemHealth($backupService, $bot);
        $actionFilter = trim((string) $request->query('aksi', ''));
        $logLevelFilter = strtoupper(trim((string) $request->query('level', 'ALL')));
        if (! in_array($logLevelFilter, ['ALL', 'ERROR', 'WARNING'], true)) {
            $logLevelFilter = 'ALL';
        }

        $activityLogs = Schema::hasTable('activity_logs')
            ? ActivityLog::query()
                ->when($actionFilter !== '', fn ($q) => $q->where('action', $actionFilter))
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        $logViewer = $this->readRecentLogs($logLevelFilter, 80);

        return view('dev.monitor', [
            'health' => $health,
            'maintenance' => $maintenance->getState(),
            'schedule' => $backupService->getSchedule(),
            'scheduleSummary' => $backupService->formatScheduleSummary(),
            'backupFiles' => $backupService->listBackups(10),
            'activityLogs' => $activityLogs,
            'actionFilter' => $actionFilter,
            'logViewer' => $logViewer,
            'logLevelFilter' => $logLevelFilter,
            'hasFullAccess' => (bool) $request->user()?->hasDeveloperFullAccess(),
        ]);
    }

    public function toggleMaintenance(Request $request, MaintenanceModeService $maintenance)
    {
        $enable = $request->boolean('enable');

        if ($enable) {
            $data = $request->validate([
                'message' => ['nullable', 'string', 'max:320'],
                'eta' => ['nullable', 'string', 'max:80'],
            ]);

            $actor = $request->user()?->name ?: 'Developer Monitor';
            $state = $maintenance->enable($data['message'] ?? null, $data['eta'] ?? null, $actor);
            $etaNote = $state['eta'] ? " (Estimasi: {$state['eta']})" : '';
            ActivityLog::record('dev.maintenance', "Mengaktifkan Mode Pemeliharaan (HTTP 503){$etaNote}");

            return redirect()
                ->route('dev.monitor')
                ->with('warning', 'Mode Pemeliharaan aktif. Warga & petugas melihat halaman 503, sementara akun Developer, /dev/monitor, dan Bot Telegram tetap aktif.');
        }

        $maintenance->disable();
        ActivityLog::record('dev.maintenance', 'Menonaktifkan Mode Pemeliharaan — layanan publik & kader kembali online');

        return redirect()
            ->route('dev.monitor')
            ->with('success', 'Mode Pemeliharaan dinonaktifkan. Aplikasi kembali online untuk seluruh pengguna.');
    }

    public function toggleFullAccess(Request $request)
    {
        $enable = $request->boolean('enable');

        if ($enable) {
            $request->session()->put(User::SESSION_DEV_FULL_ACCESS, true);
            ActivityLog::record('dev.access_open', 'Developer membuka mode akses penuh seluruh data Posyandu');

            return redirect()
                ->route('dashboard')
                ->with('info', 'Mode Akses Penuh Developer aktif — seluruh menu & izin data Posyandu dibuka. Klik "Tutup Akses Data" di bagian atas setelah selesai.');
        }

        $request->session()->forget(User::SESSION_DEV_FULL_ACCESS);
        ActivityLog::record('dev.access_close', 'Developer menutup akses penuh & kembali ke Mode Pantau Sistem');

        return redirect()
            ->route('dev.monitor')
            ->with('success', 'Akses penuh data Posyandu ditutup. Kembali ke Mode Pantau Sistem.');
    }

    public function runBackupNow(TelegramBackupBotService $bot, DatabaseBackupService $backupService)
    {
        try {
            if ($bot->isConfigured()) {
                $res = $bot->runBackupAndSend('manual');
                ActivityLog::record('dev.maintenance', "Menjalankan backup manual ke Telegram ({$res['size_human']})");

                return redirect()
                    ->route('dev.monitor')
                    ->with('success', "Backup terkunci ({$res['filename']}, {$res['size_human']}) berhasil dibuat & dikirim ke Telegram.");
            }

            $res = $backupService->createEncryptedBackup('manual');
            ActivityLog::record('dev.maintenance', "Menjalankan backup lokal server ({$res['size_human']})");

            return redirect()
                ->route('dev.monitor')
                ->with('warning', "Backup lokal ({$res['filename']}, {$res['size_human']}) berhasil dibuat. Bot Telegram belum dikonfigurasi di .env.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('dev.monitor')
                ->with('error', 'Gagal menjalankan backup: ' . $e->getMessage());
        }
    }

    public function optimizeCache()
    {
        try {
            Artisan::call('optimize:clear');
            if (app()->environment('production')) {
                Artisan::call('optimize');
            }
            ActivityLog::record('dev.maintenance', 'Menyegarkan cache aplikasi (optimize)');

            return redirect()
                ->route('dev.monitor')
                ->with('success', 'Cache konfigurasi, rute, dan view berhasil disegarkan.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('dev.monitor')
                ->with('error', 'Gagal menyegarkan cache: ' . $e->getMessage());
        }
    }

    public function testTelegramAlert(TelegramBackupBotService $bot)
    {
        if (! $bot->isConfigured()) {
            return redirect()
                ->route('dev.monitor')
                ->with('error', 'Bot Telegram belum dikonfigurasi di .env (TELEGRAM_BACKUP_BOT_TOKEN & TELEGRAM_BACKUP_CHAT_ID).');
        }

        try {
            $wib = now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB';
            $bot->sendMessage(
                (string) config('backup.telegram_chat_id'),
                "🧪 <b>Tes Notifikasi Developer Monitor</b>\n"
                . "Posyandu Desa Alastengah\n\n"
                . "• <b>Waktu:</b> {$wib}\n"
                . "• <b>Status:</b> Koneksi bot & alert error 500 aktif normal."
            );
            ActivityLog::record('dev.maintenance', 'Mengirim tes notifikasi kesehatan ke Bot Telegram');

            return redirect()
                ->route('dev.monitor')
                ->with('success', 'Pesan tes berhasil dikirim ke Bot Telegram Admin.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('dev.monitor')
                ->with('error', 'Gagal mengirim pesan tes Telegram: ' . $e->getMessage());
        }
    }

    public function clearLogs()
    {
        $logDir = storage_path('logs');
        $cleared = 0;
        if (is_dir($logDir)) {
            $files = glob($logDir . DIRECTORY_SEPARATOR . 'laravel*.log') ?: [];
            foreach ($files as $file) {
                if (is_file($file)) {
                    @file_put_contents($file, '');
                    $cleared++;
                }
            }
        }

        ActivityLog::record('dev.maintenance', "Membersihkan {$cleared} file log Laravel");

        return redirect()
            ->route('dev.monitor')
            ->with('success', "Log Laravel berhasil dibersihkan ({$cleared} file).");
    }

    /**
     * Kumpulkan metrik kesehatan sistem murni (tanpa data pribadi warga Posyandu).
     *
     * @return array<string, mixed>
     */
    public function collectSystemHealth(DatabaseBackupService $backupService, TelegramBackupBotService $bot): array
    {
        $dbOk = false;
        $dbLatencyMs = null;
        $dbError = null;
        $dbDriver = DB::getDriverName();

        $t0 = microtime(true);
        try {
            DB::select('SELECT 1');
            $dbOk = true;
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 2);
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        $extensions = [
            'pdo_mysql' => extension_loaded('pdo_mysql'),
            'zip' => extension_loaded('zip'),
            'gd' => extension_loaded('gd'),
            'mbstring' => extension_loaded('mbstring'),
            'fileinfo' => extension_loaded('fileinfo'),
            'openssl' => extension_loaded('openssl'),
        ];

        $logStats = $this->summarizeLogDirectory();
        $backupDirBytes = $this->directorySizeBytes($backupService->storageDir());
        $backupCount = count(glob($backupService->storageDir() . DIRECTORY_SEPARATOR . 'mbg_alastengah_*.zip') ?: []);

        return [
            'db_ok' => $dbOk,
            'db_driver' => $dbDriver,
            'db_latency_ms' => $dbLatencyMs,
            'db_error' => $dbError,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => (string) config('app.env'),
            'app_debug' => (bool) config('app.debug'),
            'memory_peak' => $backupService->formatBytes(memory_get_peak_usage(true)),
            'extensions' => $extensions,
            'bot_configured' => $bot->isConfigured(),
            'zip_locked' => trim((string) config('backup.zip_password', '')) !== '',
            'notify_errors' => (bool) config('backup.notify_errors', true),
            'backup_count' => $backupCount,
            'backup_size' => $backupService->formatBytes($backupDirBytes),
            'log_size' => $backupService->formatBytes($logStats['bytes']),
            'log_errors_today' => $logStats['errors_today'],
            'server_time_wib' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB',
        ];
    }

    /**
     * @return array{filename: ?string, entries: array<int, array{time: string, level: string, message: string}>}
     */
    private function readRecentLogs(string $levelFilter = 'ALL', int $limit = 80): array
    {
        $logDir = storage_path('logs');
        $files = is_dir($logDir) ? (glob($logDir . DIRECTORY_SEPARATOR . 'laravel*.log') ?: []) : [];
        if ($files === []) {
            return ['filename' => null, 'entries' => []];
        }

        usort($files, static fn (string $a, string $b) => (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0));
        $latest = $files[0];

        // Baca maksimal 256 KB terakhir agar super ringan di shared hosting
        $size = (int) (@filesize($latest) ?: 0);
        if ($size === 0) {
            return ['filename' => basename($latest), 'entries' => []];
        }

        $readBytes = min($size, 262144);
        $handle = @fopen($latest, 'rb');
        if (! $handle) {
            return ['filename' => basename($latest), 'entries' => []];
        }
        if ($size > $readBytes) {
            fseek($handle, -$readBytes, SEEK_END);
        }
        $chunk = (string) fread($handle, $readBytes);
        fclose($handle);

        $lines = preg_split('/\r?\n/', $chunk) ?: [];
        $entries = [];
        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+[^.]+\.([A-Z]+):\s+(.*)$/', $line, $m)) {
                $lvl = strtoupper($m[2]);
                if ($levelFilter === 'ERROR' && ! in_array($lvl, ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)) {
                    continue;
                }
                if ($levelFilter === 'WARNING' && ! in_array($lvl, ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)) {
                    continue;
                }
                $entries[] = [
                    'time' => $m[1],
                    'level' => $lvl,
                    'message' => mb_substr(trim($m[3]), 0, 320),
                ];
            }
        }

        $entries = array_reverse(array_slice($entries, -$limit));

        return [
            'filename' => basename($latest),
            'entries' => $entries,
        ];
    }

    /**
     * @return array{bytes: int, errors_today: int}
     */
    private function summarizeLogDirectory(): array
    {
        $logDir = storage_path('logs');
        $files = is_dir($logDir) ? (glob($logDir . DIRECTORY_SEPARATOR . 'laravel*.log') ?: []) : [];
        $bytes = 0;
        $errorsToday = 0;
        $todayPrefix = '[' . now()->timezone('Asia/Jakarta')->format('Y-m-d');

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }
            $size = (int) (@filesize($file) ?: 0);
            $bytes += $size;

            if ($size > 0 && (@filemtime($file) ?: 0) >= strtotime('today')) {
                $readBytes = min($size, 262144);
                $handle = @fopen($file, 'rb');
                if ($handle) {
                    if ($size > $readBytes) {
                        fseek($handle, -$readBytes, SEEK_END);
                    }
                    $chunk = (string) fread($handle, $readBytes);
                    fclose($handle);
                    $errorsToday += preg_match_all('/^' . preg_quote($todayPrefix, '/') . '[^\]]*\]\s+[^.]+\.(ERROR|CRITICAL|ALERT|EMERGENCY):/m', $chunk) ?: 0;
                }
            }
        }

        return ['bytes' => $bytes, 'errors_today' => $errorsToday];
    }

    private function directorySizeBytes(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $total = 0;
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                $total += (int) (@filesize($file) ?: 0);
            }
        }

        return $total;
    }
}
