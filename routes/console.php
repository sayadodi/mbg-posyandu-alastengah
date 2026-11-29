<?php

use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\TelegramBackupBotService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mbg:backup-now', function (TelegramBackupBotService $bot) {
    $this->info('Membuat backup database terkunci (.zip) & mengirim ke Telegram...');
    $result = $bot->runBackupAndSend('manual');
    $lockStatus = $result['encrypted'] ? 'terkunci sandi ZIP' : 'tanpa sandi';
    $this->info("Sukses: {$result['filename']} ({$result['size_human']}, {$lockStatus}).");
})->purpose('Buat backup database terkunci ZIP dan kirim manual ke Bot Telegram');

Artisan::command('mbg:backup-tick', function (DatabaseBackupService $backupService, TelegramBackupBotService $bot) {
    $backupService->recordCronHeartbeat();

    if (! $bot->isConfigured()) {
        $this->line('Bot Telegram belum dikonfigurasi, dilewati.');

        return 0;
    }

    if (! $backupService->isAutoBackupDue()) {
        $this->line('Belum waktunya backup otomatis.');

        return 0;
    }

    $result = $bot->runBackupAndSend('otomatis');
    $this->info("Backup otomatis terkirim: {$result['filename']} ({$result['size_human']}).");

    return 0;
})->purpose('Cek jadwal backup otomatis dari pengaturan Bot Telegram dan jalankan bila waktunya tiba');

Artisan::command('mbg:telegram-setup {--url=}', function (TelegramBackupBotService $bot) {
    $baseUrl = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
    $webhookUrl = $baseUrl . '/api/telegram/backup-webhook';
    $this->info("Mendaftarkan webhook ke: {$webhookUrl}");

    $res = $bot->registerWebhookAndCommands($webhookUrl);
    $this->info('Webhook Telegram : ' . (($res['webhook']['ok'] ?? false) ? 'OK' : 'GAGAL'));
    $this->info('Menu Perintah ID : ' . (($res['commands']['ok'] ?? false) ? 'OK' : 'GAGAL'));
})->purpose('Daftarkan Webhook HTTPS dan daftar perintah Bahasa Indonesia ke Bot Telegram');

Artisan::command('mbg:make-developer {--email=} {--password=} {--name=Developer Sistem}', function () {
    $email = strtolower(trim((string) ($this->option('email') ?: env('DEVELOPER_EMAIL', ''))));
    $password = (string) ($this->option('password') ?: env('DEVELOPER_PASSWORD', ''));
    $name = trim((string) $this->option('name')) ?: 'Developer Sistem';

    if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Email developer tidak valid. Kirim --email=nama@domain.com atau set DEVELOPER_EMAIL di .env.');

        return 1;
    }

    if (strlen($password) < 8) {
        $this->error('Kata sandi developer minimal 8 karakter. Kirim --password=... atau set DEVELOPER_PASSWORD di .env.');

        return 1;
    }

    $user = User::updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => 'developer',
            'dusun_id' => null,
        ]
    );

    $this->info("Akun Developer siap digunakan: {$user->name} <{$user->email}> (role: developer).");

    return 0;
})->purpose('Buat atau perbarui akun khusus Developer (pantau sistem + toggle akses penuh)');

Schedule::command('mbg:backup-tick')->everyFiveMinutes()->withoutOverlapping();
