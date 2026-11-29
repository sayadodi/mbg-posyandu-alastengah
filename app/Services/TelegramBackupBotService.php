<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class TelegramBackupBotService
{
    private const PRESET_TIMES = ['00:00', '02:00', '06:00', '12:00', '20:00', '22:00'];

    public function __construct(
        private readonly DatabaseBackupService $backupService,
        private readonly ?MaintenanceModeService $maintenanceService = null,
    ) {}

    private function maintenance(): MaintenanceModeService
    {
        return $this->maintenanceService ?? app(MaintenanceModeService::class);
    }

    public function isConfigured(): bool
    {
        return trim((string) config('backup.telegram_bot_token', '')) !== ''
            && trim((string) config('backup.telegram_chat_id', '')) !== '';
    }

    public function handleUpdate(array $update): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);

            return;
        }

        if (isset($update['message']) && is_array($update['message'])) {
            $this->handleMessage($update['message']);
        }
    }

    /**
     * Jalankan backup & kirim dokumen ZIP terenkripsi ke chat admin Telegram.
     *
     * @return array<string, mixed>
     */
    public function runBackupAndSend(string $trigger = 'manual', ?string $chatId = null): array
    {
        $targetChatId = $chatId ?: (string) config('backup.telegram_chat_id', '');
        if ($targetChatId === '') {
            throw new RuntimeException('TELEGRAM_BACKUP_CHAT_ID belum diatur di .env.');
        }

        $backup = $this->backupService->createEncryptedBackup($trigger);
        $this->sendBackupDocument($targetChatId, $backup, $trigger === 'otomatis' ? 'Otomatis' : 'Manual');

        return $backup;
    }

    /**
     * Daftarkan webhook HTTPS + daftar menu perintah Bahasa Indonesia ke Telegram.
     *
     * @return array{webhook: array<string, mixed>, commands: array<string, mixed>}
     */
    public function registerWebhookAndCommands(string $webhookUrl): array
    {
        $secret = (string) config('backup.telegram_webhook_secret', '');
        if ($secret === '') {
            throw new RuntimeException('TELEGRAM_BACKUP_WEBHOOK_SECRET belum diatur di .env.');
        }

        $webhookResp = $this->apiPost('setWebhook', [
            'url' => $webhookUrl,
            'secret_token' => $secret,
            'allowed_updates' => ['message', 'callback_query'],
            'drop_pending_updates' => true,
        ]);

        $commandsResp = $this->apiPost('setMyCommands', [
            'commands' => [
                ['command' => 'menu', 'description' => 'Buka menu utama bot backup'],
                ['command' => 'backup', 'description' => 'Jalankan backup manual sekarang'],
                ['command' => 'otomatis', 'description' => 'Atur jadwal backup otomatis'],
                ['command' => 'setjam', 'description' => 'Atur jam backup (contoh: /setjam 02:00)'],
                ['command' => 'maintenance', 'description' => 'Aktifkan/matikan mode pemeliharaan (503)'],
                ['command' => 'status', 'description' => 'Lihat status jadwal & ringkasan data'],
                ['command' => 'kesehatan', 'description' => 'Cek kesehatan server, DB, cron & log'],
                ['command' => 'aktivitas', 'description' => 'Lihat 8 aktivitas terakhir petugas'],
                ['command' => 'riwayat', 'description' => 'Lihat daftar 5 backup terakhir'],
                ['command' => 'bantuan', 'description' => 'Panduan penggunaan & cara restore'],
            ],
        ]);

        return [
            'webhook' => $webhookResp,
            'commands' => $commandsResp,
        ];
    }

    /**
     * Kirim notifikasi singkat ke Telegram Admin jika terjadi error server tak terduga (HTTP 500).
     * Dibatasi cooldown 5 menit per lokasi error agar tidak pernah spam & tanpa data sensitif/NIK.
     */
    public function notifyServerError(\Throwable $e, ?Request $request = null): void
    {
        if (! config('backup.notify_errors', true) || ! $this->isConfigured()) {
            return;
        }

        // Abaikan exception normal (validasi, auth, CSRF 419, 403, 404, 429)
        if (
            $e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof ModelNotFoundException
            || $e instanceof TokenMismatchException
        ) {
            return;
        }
        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            return;
        }

        $fingerprint = 'mbg_tg_err_' . md5(get_class($e) . '|' . $e->getFile() . '|' . $e->getLine());
        if (! Cache::add($fingerprint, 1, 300)) {
            return;
        }

        $chatId = (string) config('backup.telegram_chat_id', '');
        $wibTime = now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') . ' WIB';
        $relFile = str_replace([base_path() . DIRECTORY_SEPARATOR, base_path() . '/'], '', $e->getFile());
        $shortMsg = mb_substr(preg_replace('/\s+/', ' ', trim($e->getMessage())) ?: '(tanpa pesan)', 0, 220);

        $reqLine = 'CLI / Background';
        $actorLine = 'Sistem / Tamu';
        if ($request) {
            $reqLine = $request->method() . ' /' . ltrim($request->path(), '/');
            $u = $request->user();
            if ($u) {
                $actorLine = $u->name . ' (' . ($u->isSuperAdmin() ? 'Super Admin' : 'Petugas Dusun') . ')';
            }
        }

        $text = "🚨 <b>Laporan Error Server (HTTP 500)</b>\n"
            . "Posyandu Desa Alastengah\n\n"
            . "• <b>Waktu:</b> {$wibTime}\n"
            . "• <b>Halaman:</b> <code>" . e($reqLine) . "</code>\n"
            . "• <b>Pengguna:</b> " . e($actorLine) . "\n"
            . "• <b>Jenis:</b> <code>" . e(class_basename($e)) . "</code>\n"
            . "• <b>Lokasi:</b> <code>" . e($relFile) . ':' . $e->getLine() . "</code>\n"
            . "• <b>Pesan:</b> " . e($shortMsg) . "\n\n"
            . '<i>Notifikasi identik berikutnya ditahan 5 menit agar tidak spam.</i>';

        $this->sendMessage($chatId, $text);
    }

    private function handleMessage(array $message): void
    {
        $chatId = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));

        if ($chatId === '') {
            return;
        }

        if (! $this->isAuthorizedChat($chatId)) {
            $this->sendMessage($chatId, "⛔ <b>Akses ditolak.</b>\nBot ini khusus admin Posyandu Desa Alastengah.");

            return;
        }

        if ($text === '') {
            return;
        }

        // Ambil perintah utama (hapus @NamaBot jika ada)
        $parts = preg_split('/\s+/', $text, 2) ?: [''];
        $rawCommand = strtolower((string) ($parts[0] ?? ''));
        $command = preg_replace('/@.+$/', '', $rawCommand) ?? $rawCommand;
        $arg = trim((string) ($parts[1] ?? ''));

        switch ($command) {
            case '/start':
            case '/menu':
                $this->sendMessage($chatId, $this->mainMenuText(), $this->mainMenuKeyboard());
                break;

            case '/backup':
                $this->executeInteractiveManualBackup($chatId);
                break;

            case '/otomatis':
                $this->sendMessage($chatId, $this->autoSettingsText(), $this->autoSettingsKeyboard());
                break;

            case '/setjam':
                $this->handleSetTimeCommand($chatId, $arg);
                break;

            case '/maintenance':
            case '/pemeliharaan':
                $this->handleMaintenanceCommand($chatId, $arg);
                break;

            case '/status':
                $this->sendMessage($chatId, $this->statusText(), $this->backToMenuKeyboard(true));
                break;

            case '/kesehatan':
                $this->sendMessage($chatId, $this->healthText(), $this->backToMenuKeyboard(false));
                break;

            case '/aktivitas':
                $this->sendMessage($chatId, $this->activityText(), $this->backToMenuKeyboard(false));
                break;

            case '/riwayat':
                $this->sendMessage($chatId, $this->historyText(), $this->historyKeyboard());
                break;

            case '/bantuan':
            case '/help':
                $this->sendMessage($chatId, $this->helpText(), $this->backToMenuKeyboard(false));
                break;

            default:
                $this->sendMessage(
                    $chatId,
                    "Perintah tidak dikenali. Silakan pilih menu di bawah atau ketik /menu.",
                    $this->mainMenuKeyboard()
                );
                break;
        }
    }

    private function handleCallbackQuery(array $callback): void
    {
        $callbackId = (string) ($callback['id'] ?? '');
        $data = (string) ($callback['data'] ?? '');
        $message = is_array($callback['message'] ?? null) ? $callback['message'] : [];
        $chatId = (string) ($message['chat']['id'] ?? $callback['from']['id'] ?? '');
        $messageId = (int) ($message['message_id'] ?? 0);

        if ($chatId === '') {
            return;
        }

        if (! $this->isAuthorizedChat($chatId)) {
            if ($callbackId !== '') {
                $this->answerCallbackQuery($callbackId, 'Akses ditolak.');
            }

            return;
        }

        if ($data === 'menu') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->mainMenuText(), $this->mainMenuKeyboard());

            return;
        }

        if ($data === 'backup_now') {
            $this->answerCallbackQuery($callbackId, 'Membuat backup database terkunci...');
            $this->executeInteractiveManualBackup($chatId);

            return;
        }

        if ($data === 'status') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->statusText(), $this->backToMenuKeyboard(true));

            return;
        }

        if ($data === 'auto_menu') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->autoSettingsText(), $this->autoSettingsKeyboard());

            return;
        }

        if ($data === 'auto_toggle') {
            $schedule = $this->backupService->getSchedule();
            $nextEnabled = ! $schedule['enabled'];
            $this->backupService->saveSchedule(['enabled' => $nextEnabled]);
            $this->answerCallbackQuery($callbackId, $nextEnabled ? 'Backup otomatis diaktifkan.' : 'Backup otomatis dinonaktifkan.');
            $this->editOrSend($chatId, $messageId, $this->autoSettingsText(), $this->autoSettingsKeyboard());

            return;
        }

        if ($data === 'freq_daily' || $data === 'freq_weekly') {
            $freq = $data === 'freq_weekly' ? 'weekly' : 'daily';
            $this->backupService->saveSchedule(['frequency' => $freq]);
            $this->answerCallbackQuery($callbackId, $freq === 'weekly' ? 'Frekuensi: Mingguan.' : 'Frekuensi: Setiap Hari.');
            $this->editOrSend($chatId, $messageId, $this->autoSettingsText(), $this->autoSettingsKeyboard());

            return;
        }

        if (preg_match('/^dow_([0-6])$/', $data, $m)) {
            $dow = (int) $m[1];
            $dayName = DatabaseBackupService::DAY_NAMES[$dow] ?? 'Minggu';
            $this->backupService->saveSchedule(['day_of_week' => $dow, 'frequency' => 'weekly']);
            $this->answerCallbackQuery($callbackId, "Hari backup: Setiap {$dayName}.");
            $this->editOrSend($chatId, $messageId, $this->autoSettingsText(), $this->autoSettingsKeyboard());

            return;
        }

        if (preg_match('/^time_(([01]\d|2[0-3]):[0-5]\d)$/', $data, $m)) {
            $time = $m[1];
            $this->backupService->saveSchedule(['time' => $time]);
            $this->answerCallbackQuery($callbackId, "Jam backup diatur ke {$time} WIB.");
            $this->editOrSend($chatId, $messageId, $this->autoSettingsText(), $this->autoSettingsKeyboard());

            return;
        }

        if ($data === 'history') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->historyText(), $this->historyKeyboard());

            return;
        }

        if ($data === 'activity') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->activityText(), $this->backToMenuKeyboard(false));

            return;
        }

        if ($data === 'health') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->healthText(), $this->backToMenuKeyboard(false));

            return;
        }

        if ($data === 'maint_menu') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->maintenanceText(), $this->maintenanceKeyboard());

            return;
        }

        if ($data === 'maint_on' || $data === 'maint_on_10' || $data === 'maint_on_30') {
            $eta = match ($data) {
                'maint_on_10' => '±10 menit',
                'maint_on_30' => '±30 menit',
                default => null,
            };
            $this->maintenance()->enable(null, $eta, 'Bot Telegram');
            $etaSuffix = $eta ? " ({$eta})" : '';
            ActivityLog::record('dev.maintenance', "Mengaktifkan Mode Pemeliharaan via Bot Telegram{$etaSuffix}");
            $this->answerCallbackQuery($callbackId, 'Mode Pemeliharaan diaktifkan.');
            $this->editOrSend($chatId, $messageId, $this->maintenanceText(), $this->maintenanceKeyboard());

            return;
        }

        if ($data === 'maint_off') {
            $this->maintenance()->disable();
            ActivityLog::record('dev.maintenance', 'Menonaktifkan Mode Pemeliharaan via Bot Telegram — layanan online');
            $this->answerCallbackQuery($callbackId, 'Mode Pemeliharaan dimatikan. Layanan kembali online.');
            $this->editOrSend($chatId, $messageId, $this->maintenanceText(), $this->maintenanceKeyboard());

            return;
        }

        if ($data === 'send_latest') {
            $latest = $this->backupService->listBackups(1);
            if ($latest === []) {
                $this->answerCallbackQuery($callbackId, 'Belum ada arsip backup di server.');

                return;
            }
            $this->answerCallbackQuery($callbackId, 'Mengirim arsip backup terakhir...');
            $file = $latest[0];
            $this->sendExistingZipDocument($chatId, $file['path'], $file['filename'], $file['size_human'], $file['modified_at']);

            return;
        }

        if ($data === 'help') {
            $this->answerCallbackQuery($callbackId);
            $this->editOrSend($chatId, $messageId, $this->helpText(), $this->backToMenuKeyboard(false));

            return;
        }

        $this->answerCallbackQuery($callbackId);
    }

    private function handleSetTimeCommand(string $chatId, string $arg): void
    {
        if (! preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', $arg, $m)) {
            $this->sendMessage(
                $chatId,
                "⚠️ Format jam tidak valid.\nGunakan format 24 jam WIB, contoh:\n<code>/setjam 02:00</code> atau <code>/setjam 21:30</code>",
                $this->autoSettingsKeyboard()
            );

            return;
        }

        $normalized = str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
        $this->backupService->saveSchedule(['time' => $normalized, 'enabled' => true]);

        $this->sendMessage(
            $chatId,
            "✅ Jam backup otomatis diperbarui menjadi <b>{$normalized} WIB</b>.\n\n" . $this->autoSettingsText(),
            $this->autoSettingsKeyboard()
        );
    }

    private function handleMaintenanceCommand(string $chatId, string $arg): void
    {
        $trimmed = trim($arg);
        if ($trimmed === '') {
            $this->sendMessage($chatId, $this->maintenanceText(), $this->maintenanceKeyboard());

            return;
        }

        $parts = preg_split('/\s+/', $trimmed, 2) ?: [''];
        $sub = strtolower((string) ($parts[0] ?? ''));
        $customNote = trim((string) ($parts[1] ?? ''));

        if (in_array($sub, ['on', 'aktif', 'nyala', '1'], true)) {
            $this->maintenance()->enable($customNote !== '' ? $customNote : null, null, 'Bot Telegram');
            ActivityLog::record('dev.maintenance', 'Mengaktifkan Mode Pemeliharaan via perintah Telegram');
            $this->sendMessage(
                $chatId,
                "🔧 <b>Mode Pemeliharaan diaktifkan.</b>\nWarga &amp; kader melihat halaman 503. Jalur Developer dan Bot Telegram tetap aktif.\n\n"
                . $this->maintenanceText(),
                $this->maintenanceKeyboard()
            );

            return;
        }

        if (in_array($sub, ['off', 'mati', 'nonaktif', '0'], true)) {
            $this->maintenance()->disable();
            ActivityLog::record('dev.maintenance', 'Menonaktifkan Mode Pemeliharaan via perintah Telegram — layanan online');
            $this->sendMessage(
                $chatId,
                "✅ <b>Mode Pemeliharaan dinonaktifkan.</b>\nAplikasi Posyandu kembali online untuk seluruh warga &amp; kader.\n\n"
                . $this->maintenanceText(),
                $this->maintenanceKeyboard()
            );

            return;
        }

        $this->sendMessage(
            $chatId,
            "Gunakan:\n• <code>/maintenance</code> — buka tombol kendali\n• <code>/maintenance on</code> atau <code>/maintenance on Sedang update ±10 menit</code>\n• <code>/maintenance off</code> — buka layanan kembali",
            $this->maintenanceKeyboard()
        );
    }

    private function executeInteractiveManualBackup(string $chatId): void
    {
        $lock = Cache::lock('mbg_telegram_backup_run', 25);
        if (! $lock->get()) {
            $this->sendMessage($chatId, '⏳ Backup lain sedang berjalan. Mohon tunggu beberapa detik lalu coba lagi.');

            return;
        }

        try {
            $this->sendMessage($chatId, '⏳ Sedang membuat backup database terkunci (.zip)...');
            $this->runBackupAndSend('manual', $chatId);
        } catch (\Throwable $e) {
            Log::error('Gagal menjalankan backup manual Telegram', ['error' => $e->getMessage()]);
            $this->sendMessage(
                $chatId,
                '❌ <b>Gagal membuat backup:</b> ' . e($e->getMessage()),
                $this->mainMenuKeyboard()
            );
        } finally {
            $lock->release();
        }
    }

    private function isAuthorizedChat(string $chatId): bool
    {
        $allowed = trim((string) config('backup.telegram_chat_id', ''));

        return $allowed !== '' && hash_equals($allowed, $chatId);
    }

    private function mainMenuText(): string
    {
        $schedule = $this->backupService->getSchedule();
        $scheduleLabel = $this->backupService->formatScheduleSummary($schedule);
        $lastAt = $schedule['last_backup_at'] ?? 'Belum pernah';
        $lockLabel = config('backup.zip_password') !== '' ? '🔒 Aktif (ZIP AES-256)' : '⚠️ Belum dikunci';
        $serviceLabel = $this->maintenance()->isEnabled() ? '🔧 Mode Pemeliharaan (503)' : '✅ Online Normal';

        return "🛡️ <b>Bot Backup Posyandu Desa Alastengah</b>\n"
            . "Domain: <code>posyandu-alastengah.my.id</code>\n\n"
            . "• <b>Status Layanan:</b> {$serviceLabel}\n"
            . "• <b>Jadwal Otomatis:</b> " . e($scheduleLabel) . "\n"
            . "• <b>Backup Terakhir:</b> " . e($lastAt) . "\n"
            . "• <b>Kunci Sandi ZIP:</b> {$lockLabel}\n\n"
            . 'Pilih tindakan di bawah ini:';
    }

    private function autoSettingsText(): string
    {
        $s = $this->backupService->getSchedule();
        $statusText = $s['enabled'] ? '✅ Aktif' : '⏸️ Nonaktif';
        $freqText = $s['frequency'] === 'weekly'
            ? 'Mingguan (Setiap ' . (DatabaseBackupService::DAY_NAMES[$s['day_of_week']] ?? 'Minggu') . ')'
            : 'Setiap Hari';

        return "⏰ <b>Pengaturan Backup Otomatis</b>\n\n"
            . "• <b>Status:</b> {$statusText}\n"
            . "• <b>Frekuensi:</b> {$freqText}\n"
            . "• <b>Jam Kirim:</b> {$s['time']} WIB\n"
            . "• <b>Retensi Server:</b> " . (int) config('backup.retention_days', 30) . " hari\n\n"
            . "Pilih tombol di bawah untuk mengubah jadwal, atau ketik <code>/setjam 21:30</code> untuk jam custom (WIB).";
    }

    private function statusText(): string
    {
        $s = $this->backupService->getSchedule();
        $stats = $this->backupService->collectStats();
        $scheduleLabel = $this->backupService->formatScheduleSummary($s);
        $lastBackup = $s['last_backup_at']
            ? "{$s['last_backup_at']} ({$s['last_backup_trigger']}, {$s['last_backup_size']})"
            : 'Belum pernah';

        return "📊 <b>Status Sistem &amp; Ringkasan Data</b>\n\n"
            . "• <b>Total Penerima Aktif:</b> {$stats['total_penerima']} data\n"
            . "  ├ Ibu Hamil: {$stats['bumil']}\n"
            . "  ├ Ibu Menyusui: {$stats['busui']}\n"
            . "  ├ Batita: {$stats['batita']}\n"
            . "  └ Balita: {$stats['balita']}\n"
            . "• <b>Master Ibu:</b> {$stats['master_ibu']} data\n"
            . "• <b>Wilayah Dusun:</b> {$stats['dusun']} dusun\n"
            . "• <b>Akun Petugas/Admin:</b> {$stats['users']} akun\n\n"
            . "• <b>Jadwal Otomatis:</b> " . e($scheduleLabel) . "\n"
            . "• <b>Backup Terakhir:</b> " . e($lastBackup);
    }

    private function historyText(): string
    {
        $files = $this->backupService->listBackups(5);
        if ($files === []) {
            return "📁 <b>Riwayat Backup Server</b>\n\nBelum ada arsip backup tersimpan di server. Tekan <b>Backup Sekarang</b> untuk membuat backup pertama.";
        }

        $lines = ["📁 <b>5 Arsip Backup Terakhir di Server</b>\n"];
        foreach ($files as $i => $file) {
            $num = $i + 1;
            $lines[] = "{$num}. <code>" . e($file['filename']) . "</code>\n    └ {$file['modified_at']} • {$file['size_human']}";
        }
        $lines[] = "\n<i>Arsip otomatis dihapus setelah " . (int) config('backup.retention_days', 30) . ' hari agar ruang server tetap lega.</i>';

        return implode("\n", $lines);
    }

    private function healthText(): string
    {
        $health = app(\App\Http\Controllers\DeveloperMonitorController::class)
            ->collectSystemHealth($this->backupService, $this);
        $schedule = $this->backupService->getSchedule();

        $dbLine = $health['db_ok']
            ? "✅ Terhubung ({$health['db_latency_ms']} ms, {$health['db_driver']})"
            : '❌ Gangguan koneksi DB';
        $debugLine = $health['app_debug'] ? '⚠️ ON' : '✅ OFF';
        $cronLine = $schedule['last_tick_at'] ?? 'Belum terdeteksi';
        $maintLine = $this->maintenance()->isEnabled() ? '🔧 Pemeliharaan Aktif (503)' : '✅ Online Normal';

        return "🩺 <b>Kesehatan Sistem Aplikasi</b>\n"
            . "Posyandu Desa Alastengah\n\n"
            . "• <b>Layanan:</b> {$maintLine}\n"
            . "• <b>Database:</b> {$dbLine}\n"
            . "• <b>Runtime:</b> PHP {$health['php_version']} · Laravel {$health['laravel_version']}\n"
            . "• <b>Mode:</b> " . strtoupper($health['app_env']) . " (Debug: {$debugLine})\n"
            . "• <b>Cron Terakhir:</b> " . e($cronLine) . "\n"
            . "• <b>Error Log Hari Ini:</b> {$health['log_errors_today']} error ({$health['log_size']})\n"
            . "• <b>Arsip Backup:</b> {$health['backup_count']} file ({$health['backup_size']})";
    }

    private function activityText(): string
    {
        if (! Schema::hasTable('activity_logs')) {
            return "📝 <b>Aktivitas Terakhir Petugas</b>\n\nTabel riwayat aktivitas belum tersedia.";
        }

        $logs = ActivityLog::orderByDesc('id')->limit(8)->get();
        if ($logs->isEmpty()) {
            return "📝 <b>Aktivitas Terakhir Petugas</b>\n\nBelum ada catatan aktivitas tersimpan.";
        }

        $lines = ["📝 <b>8 Aktivitas Terakhir Petugas &amp; Admin</b>\n"];
        foreach ($logs as $log) {
            $time = $log->created_at?->timezone('Asia/Jakarta')->format('d/m H:i') ?? '-';
            $dusunPart = $log->dusun_nama ? " ({$log->dusun_nama})" : '';
            $lines[] = "• <b>{$time}</b> — " . e($log->user_name . $dusunPart) . "\n  └ " . e($log->summary);
        }

        return implode("\n", $lines);
    }

    private function helpText(): string
    {
        return "❓ <b>Panduan Bot Backup Posyandu</b>\n\n"
            . "<b>Daftar Perintah:</b>\n"
            . "• /menu — Buka menu utama interaktif\n"
            . "• /backup — Buat &amp; kirim backup manual sekarang\n"
            . "• /otomatis — Atur jadwal backup otomatis\n"
            . "• /setjam <code>HH:MM</code> — Atur jam custom WIB (misal <code>/setjam 21:30</code>)\n"
            . "• /maintenance — Aktifkan/matikan Mode Pemeliharaan (<code>/maintenance on</code> / <code>off</code>)\n"
            . "• /status — Cek jumlah data &amp; jadwal\n"
            . "• /kesehatan — Cek kesehatan server, DB, cron &amp; log\n"
            . "• /aktivitas — Lihat 8 aktivitas terakhir petugas\n"
            . "• /riwayat — Lihat 5 file backup terakhir\n\n"
            . "<b>Cara Restore Database:</b>\n"
            . "1. Unduh file <code>.zip</code> dari chat ini.\n"
            . "2. Ekstrak menggunakan 7-Zip / WinRAR / ZArchiver / Windows 11 lalu masukkan <b>kode sandi backup admin</b>.\n"
            . "3. Buka <b>phpMyAdmin</b> → pilih database → tab <b>Import</b> → pilih file <code>.sql</code> hasil ekstrak → klik <b>Import</b>.";
    }

    private function maintenanceText(): string
    {
        $state = $this->maintenance()->getState();
        $statusText = $state['enabled'] ? '🔧 AKTIF (Publik & Kader melihat halaman 503)' : '✅ NONAKTIF (Layanan Online Normal)';
        $extra = '';
        if ($state['enabled']) {
            $extra = "• <b>Aktif Sejak:</b> " . e($state['enabled_at'] ?? '-') . "\n"
                . ($state['eta'] ? "• <b>Estimasi:</b> " . e($state['eta']) . "\n" : '')
                . "• <b>Pesan:</b> " . e($state['message']) . "\n";
        }

        return "🔧 <b>Kendali Mode Pemeliharaan</b>\n\n"
            . "• <b>Status:</b> {$statusText}\n"
            . $extra . "\n"
            . "<i>Jalur /dev/monitor, /login, dan Bot Telegram tetap terbuka selama pemeliharaan.</i>\n"
            . "Bisa juga ketik: <code>/maintenance on Sedang update ±10 menit</code> atau <code>/maintenance off</code>.";
    }

    private function maintenanceKeyboard(): array
    {
        if ($this->maintenance()->isEnabled()) {
            return [
                'inline_keyboard' => [
                    [['text' => '✅ Buka Layanan Kembali (OFF)', 'callback_data' => 'maint_off']],
                    [['text' => '⬅️ Menu Utama', 'callback_data' => 'menu']],
                ],
            ];
        }

        return [
            'inline_keyboard' => [
                [['text' => '🔧 Aktifkan Pemeliharaan Sekarang', 'callback_data' => 'maint_on']],
                [
                    ['text' => '⏱️ Aktifkan (±10 menit)', 'callback_data' => 'maint_on_10'],
                    ['text' => '⏱️ Aktifkan (±30 menit)', 'callback_data' => 'maint_on_30'],
                ],
                [['text' => '⬅️ Menu Utama', 'callback_data' => 'menu']],
            ],
        ];
    }

    private function mainMenuKeyboard(): array
    {
        $maintBtnText = $this->maintenance()->isEnabled()
            ? '🔧 Pemeliharaan: AKTIF'
            : '🔧 Mode Pemeliharaan';

        return [
            'inline_keyboard' => [
                [['text' => '📦 Backup Sekarang', 'callback_data' => 'backup_now']],
                [
                    ['text' => '⏰ Atur Backup Otomatis', 'callback_data' => 'auto_menu'],
                    ['text' => '📊 Status & Data', 'callback_data' => 'status'],
                ],
                [
                    ['text' => '📝 Aktivitas Petugas', 'callback_data' => 'activity'],
                    ['text' => '🩺 Kesehatan Sistem', 'callback_data' => 'health'],
                ],
                [
                    ['text' => $maintBtnText, 'callback_data' => 'maint_menu'],
                    ['text' => '📁 Riwayat Backup', 'callback_data' => 'history'],
                ],
                [
                    ['text' => '❓ Panduan', 'callback_data' => 'help'],
                ],
            ],
        ];
    }

    private function autoSettingsKeyboard(): array
    {
        $s = $this->backupService->getSchedule();
        $rows = [
            [[
                'text' => $s['enabled'] ? '⏸️ Nonaktifkan Otomatis' : '✅ Aktifkan Otomatis',
                'callback_data' => 'auto_toggle',
            ]],
            [
                [
                    'text' => ($s['frequency'] === 'daily' ? '✅ ' : '📅 ') . 'Setiap Hari',
                    'callback_data' => 'freq_daily',
                ],
                [
                    'text' => ($s['frequency'] === 'weekly' ? '✅ ' : '🗓️ ') . 'Mingguan',
                    'callback_data' => 'freq_weekly',
                ],
            ],
        ];

        if ($s['frequency'] === 'weekly') {
            $shortDays = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];
            $dayRow = [];
            foreach ($shortDays as $dow => $label) {
                $dayRow[] = [
                    'text' => ((int) $s['day_of_week'] === $dow ? '• ' : '') . $label,
                    'callback_data' => "dow_{$dow}",
                ];
            }
            $rows[] = $dayRow;
        }

        $timeRow1 = [];
        $timeRow2 = [];
        foreach (self::PRESET_TIMES as $idx => $t) {
            $btn = [
                'text' => ($s['time'] === $t ? '✅ ' : '🕐 ') . $t,
                'callback_data' => "time_{$t}",
            ];
            if ($idx < 3) {
                $timeRow1[] = $btn;
            } else {
                $timeRow2[] = $btn;
            }
        }
        $rows[] = $timeRow1;
        $rows[] = $timeRow2;

        $rows[] = [
            ['text' => '📦 Backup Sekarang', 'callback_data' => 'backup_now'],
            ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu'],
        ];

        return ['inline_keyboard' => $rows];
    }

    private function historyKeyboard(): array
    {
        $files = $this->backupService->listBackups(1);
        $rows = [];
        if ($files !== []) {
            $rows[] = [['text' => '⬇️ Kirim Backup Terakhir', 'callback_data' => 'send_latest']];
        }
        $rows[] = [
            ['text' => '📦 Backup Baru', 'callback_data' => 'backup_now'],
            ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu'],
        ];

        return ['inline_keyboard' => $rows];
    }

    private function backToMenuKeyboard(bool $withBackupButton): array
    {
        $row = [];
        if ($withBackupButton) {
            $row[] = ['text' => '📦 Backup Sekarang', 'callback_data' => 'backup_now'];
        }
        $row[] = ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu'];

        return ['inline_keyboard' => [$row]];
    }

    private function sendBackupDocument(string $chatId, array $backup, string $modeLabel): void
    {
        $stats = $backup['stats'] ?? [];
        $lockText = ! empty($backup['encrypted'])
            ? '🔒 Terkunci Sandi ZIP (AES-256)'
            : '⚠️ Tanpa sandi ZIP';

        $caption = "✅ <b>Backup Database ({$modeLabel})</b>\n"
            . "Posyandu Desa Alastengah\n\n"
            . "• <b>Waktu:</b> {$backup['created_at']}\n"
            . "• <b>Ukuran:</b> {$backup['size_human']}\n"
            . "• <b>Keamanan:</b> {$lockText}\n"
            . "• <b>Isi Data:</b> " . ($stats['total_penerima'] ?? 0) . ' Penerima '
            . '(Bumil ' . ($stats['bumil'] ?? 0)
            . ', Busui ' . ($stats['busui'] ?? 0)
            . ', Batita ' . ($stats['batita'] ?? 0)
            . ', Balita ' . ($stats['balita'] ?? 0)
            . '), ' . ($stats['master_ibu'] ?? 0) . ' Master Ibu.';

        $this->sendFileToTelegram($chatId, (string) $backup['path'], (string) $backup['filename'], $caption);
    }

    private function sendExistingZipDocument(string $chatId, string $path, string $filename, string $sizeHuman, string $modifiedAt): void
    {
        $caption = "📁 <b>Arsip Backup Terakhir</b>\n"
            . "• <b>File:</b> <code>" . e($filename) . "</code>\n"
            . "• <b>Waktu:</b> {$modifiedAt}\n"
            . "• <b>Ukuran:</b> {$sizeHuman}\n"
            . '• <b>Keamanan:</b> 🔒 Terkunci Sandi ZIP (AES-256)';

        $this->sendFileToTelegram($chatId, $path, $filename, $caption);
    }

    private function sendFileToTelegram(string $chatId, string $path, string $filename, string $caption): void
    {
        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException("Gagal membaca file backup {$filename}.");
        }

        $url = $this->endpoint('sendDocument');
        $response = Http::timeout(60)
            ->attach('document', $contents, $filename)
            ->post($url, [
                'chat_id' => $chatId,
                'caption' => $caption,
                'parse_mode' => 'HTML',
                'reply_markup' => json_encode($this->backToMenuKeyboard(false)),
            ]);

        if (! $response->successful() || ! ($response->json('ok') === true)) {
            throw new RuntimeException('Telegram menolak unggahan backup: ' . $response->body());
        }
    }

    private function editOrSend(string $chatId, int $messageId, string $text, array $replyMarkup): void
    {
        if ($messageId > 0) {
            $resp = $this->apiPost('editMessageText', [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'reply_markup' => $replyMarkup,
            ], false);

            if (($resp['ok'] ?? false) === true) {
                return;
            }
            if (str_contains((string) ($resp['description'] ?? ''), 'message is not modified')) {
                return;
            }
        }

        $this->sendMessage($chatId, $text, $replyMarkup);
    }

    public function sendMessage(string $chatId, string $text, ?array $replyMarkup = null): array
    {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->apiPost('sendMessage', $payload, false);
    }

    private function answerCallbackQuery(string $callbackId, ?string $text = null): void
    {
        if ($callbackId === '') {
            return;
        }

        $payload = ['callback_query_id' => $callbackId];
        if ($text !== null && $text !== '') {
            $payload['text'] = $text;
        }

        $this->apiPost('answerCallbackQuery', $payload, false);
    }

    private function apiPost(string $method, array $payload, bool $throwOnError = true): array
    {
        $response = Http::timeout(20)->post($this->endpoint($method), $payload);
        $json = $response->json();
        $data = is_array($json) ? $json : ['ok' => false, 'description' => $response->body()];

        if ($throwOnError && (! $response->successful() || ($data['ok'] ?? false) !== true)) {
            throw new RuntimeException("Telegram API {$method} gagal: " . ($data['description'] ?? $response->body()));
        }

        return $data;
    }

    private function endpoint(string $method): string
    {
        $token = trim((string) config('backup.telegram_bot_token', ''));
        if ($token === '') {
            throw new RuntimeException('TELEGRAM_BACKUP_BOT_TOKEN belum diatur di .env.');
        }

        return "https://api.telegram.org/bot{$token}/{$method}";
    }
}
