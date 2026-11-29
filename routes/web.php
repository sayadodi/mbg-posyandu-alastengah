<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperMonitorController;
use App\Http\Controllers\DusunController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\KolomDinamisController;
use App\Http\Controllers\MasterIbuController;
use App\Http\Controllers\PenerimaController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\TelegramBackupController;
use Illuminate\Support\Facades\Route;

// Halaman utama publik resmi Posyandu Desa Alastengah
Route::get('/', [PortalController::class, 'index'])->name('portal.index');
Route::post('/verifikasi-nik', [PortalController::class, 'check'])
    ->middleware('throttle:12,1')
    ->name('portal.check');
Route::post('/api/verifikasi-nik', [PortalController::class, 'apiCheck'])
    ->middleware('throttle:12,1')
    ->name('portal.api.check');
Route::post('/api/cek-nik', [PortalController::class, 'apiCheck'])
    ->middleware('throttle:12,1');
Route::post('/api/telegram/backup-webhook', [TelegramBackupController::class, 'webhook'])
    ->middleware('throttle:40,1')
    ->name('telegram.backup.webhook');
Route::get('/cakupan', [PortalController::class, 'cakupan'])->name('portal.cakupan');
Route::get('/panduan', [PortalController::class, 'panduan'])->name('portal.panduan');

// Redirect tautan lama agar tetap kompatibel tanpa error 404
Route::permanentRedirect('/cek', '/');
Route::permanentRedirect('/portal', '/');
Route::redirect('/petugas/login', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/session/keep-alive', function () {
        return response()
            ->json(['ok' => true, 'csrf_token' => csrf_token()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    })->name('session.keep-alive');

    // Panel Pantau Sistem khusus Developer (tersembunyi / 404 bagi Super Admin & Petugas Dusun)
    Route::middleware('developer')->prefix('dev')->name('dev.')->group(function () {
        Route::get('/monitor', [DeveloperMonitorController::class, 'index'])->name('monitor');
        Route::post('/monitor/toggle-access', [DeveloperMonitorController::class, 'toggleFullAccess'])->name('toggle-access');
        Route::post('/monitor/maintenance', [DeveloperMonitorController::class, 'toggleMaintenance'])->name('maintenance');
        Route::post('/monitor/backup', [DeveloperMonitorController::class, 'runBackupNow'])->name('backup-now');
        Route::post('/monitor/optimize', [DeveloperMonitorController::class, 'optimizeCache'])->name('optimize');
        Route::post('/monitor/test-alert', [DeveloperMonitorController::class, 'testTelegramAlert'])->name('test-alert');
        Route::post('/monitor/clear-logs', [DeveloperMonitorController::class, 'clearLogs'])->name('clear-logs');
    });

    // Rute Data Posyandu (untuk Petugas, Super Admin, dan Developer HANYA jika membuka Mode Akses Penuh)
    Route::middleware('posyandu_access')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::prefix('penerima/{kategori}')
            ->whereIn('kategori', ['balita', 'batita', 'bumil', 'busui'])
            ->group(function () {
                Route::get('/', [PenerimaController::class, 'index'])->name('penerima.index');
                Route::post('/', [PenerimaController::class, 'store'])->name('penerima.store');
                Route::get('/template', [PenerimaController::class, 'template'])->name('penerima.template');
                Route::post('/import', [PenerimaController::class, 'import'])->name('penerima.import');
                Route::patch('/{penerima}/pindah', [PenerimaController::class, 'moveCategory'])->name('penerima.moveCategory');
                Route::put('/{penerima}', [PenerimaController::class, 'update'])->name('penerima.update');
                Route::delete('/', [PenerimaController::class, 'bulkDestroy'])->name('penerima.bulkDestroy');
                Route::delete('/{penerima}', [PenerimaController::class, 'destroy'])->name('penerima.destroy');
            });

        Route::get('/master-ibu', [MasterIbuController::class, 'index'])->name('master-ibu.index');
        Route::get('/master-ibu/search', [MasterIbuController::class, 'search'])->name('master-ibu.search');
        Route::post('/master-ibu', [MasterIbuController::class, 'store'])->name('master-ibu.store');
        Route::post('/master-ibu/sync', [MasterIbuController::class, 'sync'])->name('master-ibu.sync');
        Route::put('/master-ibu/{masterIbu}', [MasterIbuController::class, 'update'])->name('master-ibu.update');
        Route::delete('/master-ibu/{masterIbu}', [MasterIbuController::class, 'destroy'])->name('master-ibu.destroy');

        Route::get('/export', [ExportController::class, 'index'])->name('export.index');
        Route::get('/export/excel', [ExportController::class, 'excel'])->name('export.excel');
        Route::get('/export/pdf', [ExportController::class, 'pdf'])->name('export.pdf');

        Route::middleware('super_admin')->group(function () {
            Route::get('/dusun', [DusunController::class, 'index'])->name('dusun.index');
            Route::post('/dusun', [DusunController::class, 'store'])->name('dusun.store');
            Route::put('/dusun/{dusun}', [DusunController::class, 'update'])->name('dusun.update');
            Route::delete('/dusun/{dusun}', [DusunController::class, 'destroy'])->name('dusun.destroy');

            Route::get('/kolom', [KolomDinamisController::class, 'index'])->name('kolom.index');
            Route::post('/kolom', [KolomDinamisController::class, 'store'])->name('kolom.store');
            Route::put('/kolom/{kolom}', [KolomDinamisController::class, 'update'])->name('kolom.update');
            Route::delete('/kolom/{kolom}', [KolomDinamisController::class, 'destroy'])->name('kolom.destroy');

            Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
            Route::put('/pengaturan/profil', [PengaturanController::class, 'updateProfile'])->name('pengaturan.profil');
            Route::put('/pengaturan/password', [PengaturanController::class, 'updatePassword'])->name('pengaturan.password');
            Route::post('/pengaturan/users', [PengaturanController::class, 'storeUser'])->name('pengaturan.users.store');
            Route::put('/pengaturan/users/{user}', [PengaturanController::class, 'updateUser'])->name('pengaturan.users.update');
            Route::put('/pengaturan/users/{user}/password', [PengaturanController::class, 'resetUserPassword'])->name('pengaturan.users.password');
            Route::delete('/pengaturan/users/{user}', [PengaturanController::class, 'destroyUser'])->name('pengaturan.users.destroy');
        });
    });

    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
});
