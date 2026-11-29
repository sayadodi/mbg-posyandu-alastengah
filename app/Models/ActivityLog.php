<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'dusun_id',
        'dusun_nama',
        'action',
        'summary',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public static function record(string $action, string $summary, ?int $dusunId = null, ?string $dusunNama = null): void
    {
        try {
            if (! Schema::hasTable('activity_logs')) {
                return;
            }

            $user = auth()->user();
            $resolvedDusunId = $dusunId ?? ($user?->dusun_id ? (int) $user->dusun_id : null);
            $resolvedDusunNama = $dusunNama;
            if ($resolvedDusunNama === null && $resolvedDusunId !== null) {
                $resolvedDusunNama = ($user && (int) $user->dusun_id === $resolvedDusunId)
                    ? $user->dusun?->nama
                    : Dusun::where('id', $resolvedDusunId)->value('nama');
            }

            self::create([
                'user_id' => $user?->id,
                'user_name' => mb_substr((string) ($user?->name ?? 'Sistem'), 0, 120),
                'user_role' => (string) ($user?->role ?? 'system'),
                'dusun_id' => $resolvedDusunId,
                'dusun_nama' => $resolvedDusunNama ? mb_substr($resolvedDusunNama, 0, 100) : null,
                'action' => mb_substr($action, 0, 50),
                'summary' => mb_substr(trim($summary), 0, 255),
                'created_at' => now(),
            ]);

            // Jaga agar tabel audit log tetap ringkas (simpan 500 riwayat terbaru)
            if (self::count() > 550) {
                $keepFromId = self::orderByDesc('id')->skip(500)->value('id');
                if ($keepFromId) {
                    self::where('id', '<=', $keepFromId)->delete();
                }
            }
        } catch (\Throwable) {
            // Audit log tidak boleh menggagalkan proses utama
        }
    }

    public function actionMeta(): array
    {
        return match ($this->action) {
            'penerima.create' => ['label' => 'Tambah Data', 'badge' => 'badge-light-success'],
            'penerima.update' => ['label' => 'Edit Data', 'badge' => 'badge-light-primary'],
            'penerima.move' => ['label' => 'Pindah Kategori', 'badge' => 'badge-light-warning'],
            'penerima.delete' => ['label' => 'Hapus Data', 'badge' => 'badge-light-danger'],
            'penerima.bulk_delete' => ['label' => 'Hapus Massal', 'badge' => 'badge-light-danger'],
            'penerima.import' => ['label' => 'Import Excel', 'badge' => 'badge-light-info'],
            'master_ibu.delete' => ['label' => 'Hapus Master Ibu', 'badge' => 'badge-light-danger'],
            'master_ibu.sync' => ['label' => 'Sinkron Master Ibu', 'badge' => 'badge-light-info'],
            'user.create' => ['label' => 'Tambah Akun', 'badge' => 'badge-light-success'],
            'user.update' => ['label' => 'Edit Akun', 'badge' => 'badge-light-primary'],
            'user.password' => ['label' => 'Reset Sandi', 'badge' => 'badge-light-warning'],
            'user.delete' => ['label' => 'Hapus Akun', 'badge' => 'badge-light-danger'],
            'dev.access_open' => ['label' => 'Dev Buka Akses', 'badge' => 'badge-light-warning'],
            'dev.access_close' => ['label' => 'Dev Tutup Akses', 'badge' => 'badge-light-success'],
            'dev.maintenance' => ['label' => 'Perawatan Sistem', 'badge' => 'badge-light-info'],
            default => ['label' => $this->action, 'badge' => 'badge-light'],
        };
    }
}
