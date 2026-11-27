<?php

namespace App\Models;

use App\Http\Controllers\PortalController;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penerima extends Model
{
    protected $table = 'penerima';

    /** @var array<int, ?string>|null */
    private ?array $nilaiKolomMapCache = null;

    private ?int $nilaiKolomRelObjectId = null;

    protected static function booted(): void
    {
        static::saved(static fn () => PortalController::clearPublicStatsCache());
        static::deleted(static fn () => PortalController::clearPublicStatsCache());
    }

    protected $fillable = [
        'dusun_id',
        'kategori_id',
        'nik',
        'nama',
        'tanggal_lahir',
        'jenis_kelamin',
        'hpht',
        'lila',
        'nama_anak',
        'nik_anak',
        'tanggal_lahir_anak',
        'lila_anak',
        'nama_ibu',
        'nik_ibu',
        'tanggal_lahir_ibu',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'hpht' => 'date',
            'tanggal_lahir_anak' => 'date',
            'tanggal_lahir_ibu' => 'date',
        ];
    }

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class, 'dusun_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPenerima::class, 'kategori_id');
    }

    public function nilaiKolom(): HasMany
    {
        return $this->hasMany(NilaiKolomDinamis::class, 'penerima_id');
    }

    public function nilaiUntukKolom(int $kolomId): ?string
    {
        return $this->nilaiKolomMap()[$kolomId] ?? null;
    }

    public function nilaiKolomMap(): array
    {
        $collection = $this->nilaiKolom;
        $objId = spl_object_id($collection);

        if ($this->nilaiKolomMapCache === null || $this->nilaiKolomRelObjectId !== $objId) {
            $this->nilaiKolomMapCache = [];
            foreach ($collection as $row) {
                $this->nilaiKolomMapCache[(int) $row->kolom_id] = $row->nilai;
            }
            $this->nilaiKolomRelObjectId = $objId;
        }

        return $this->nilaiKolomMapCache;
    }

    /**
     * Klasifikasi warna validasi: 'danger' (Merah), 'warning' (Kuning), atau 'success' (Hijau).
     */
    public function validationSeverity(?string $kodeKategori = null): string
    {
        $warnings = $this->guidelineWarnings($kodeKategori);
        if (empty($warnings)) {
            return 'success';
        }

        foreach ($warnings as $warn) {
            if (($warn['type'] ?? '') === 'danger') {
                return 'danger';
            }
        }

        return 'warning';
    }

    public static function expectedDobSegmentFrom(CarbonInterface $dob, string $jenisKelamin): string
    {
        $day = (int) $dob->format('d') + (strtoupper($jenisKelamin) === 'P' ? 40 : 0);

        return sprintf('%02d%s%s', $day, $dob->format('m'), $dob->format('y'));
    }

    public function expectedNikDobSegment(): ?string
    {
        if (! $this->tanggal_lahir || ! $this->jenis_kelamin) {
            return null;
        }

        return self::expectedDobSegmentFrom($this->tanggal_lahir, $this->jenis_kelamin);
    }

    public function isNikConsistentWithDob(): bool
    {
        $expected = $this->expectedNikDobSegment();
        if (! $expected || ! preg_match('/^\d{16}$/', (string) $this->nik)) {
            return false;
        }

        return substr((string) $this->nik, 6, 6) === $expected;
    }

    public static function ageInMonths(?CarbonInterface $date): ?int
    {
        if (! $date || $date->isFuture()) {
            return null;
        }

        return (int) $date->diffInMonths(now());
    }

    public static function formatAgeWithMonths(?CarbonInterface $date, bool $includeTotalMonths = true): ?string
    {
        if (! $date || $date->isFuture()) {
            return null;
        }

        $diff = $date->diff(now());
        $totalMonths = (int) $date->diffInMonths(now());

        if ($diff->y > 0) {
            $base = $diff->y . ' thn' . ($diff->m > 0 ? ' ' . $diff->m . ' bln' : '');
        } elseif ($diff->m > 0) {
            $base = $diff->m . ' bln';
        } else {
            $base = $diff->d . ' hr';
        }

        if ($includeTotalMonths && $diff->y > 0) {
            return "{$base} ({$totalMonths} bln)";
        }

        return $base;
    }

    /**
     * Kembalikan daftar peringatan validasi berdasarkan pedoman template-04.
     *
     * @return array<int, array{type: string, label: string}>
     */
    public function guidelineWarnings(?string $kodeKategori = null): array
    {
        $kode = $kodeKategori ?? $this->kategori?->kode;
        $warnings = [];

        if (! $this->isNikConsistentWithDob()) {
            $warnings[] = ['type' => 'danger', 'label' => 'NIK ≠ Tgl Lahir/JK'];
        }

        if ($this->nik && ($this->nik === $this->nik_anak || $this->nik === $this->nik_ibu)) {
            $warnings[] = ['type' => 'danger', 'label' => 'NIK sama dengan pendamping'];
        }

        $months = self::ageInMonths($this->tanggal_lahir);

        if (in_array($kode, ['bumil', 'busui'], true) && strtoupper((string) $this->jenis_kelamin) !== 'P') {
            $warnings[] = ['type' => 'danger', 'label' => 'Gender wajib P'];
        }

        if ($months !== null && $months < 6) {
            $warnings[] = ['type' => 'danger', 'label' => 'Usia < 6 bln'];
        }

        if ($kode === 'bumil') {
            if ($this->hpht && ($this->hpht->isFuture() || $this->hpht->lt(now()->subMonths(11)->startOfDay()))) {
                $warnings[] = ['type' => 'danger', 'label' => 'HPHT > 11 bln'];
            }
        } elseif ($kode === 'busui') {
            if (empty($this->nama_anak) || empty($this->nik_anak) || ! $this->tanggal_lahir_anak) {
                $warnings[] = ['type' => 'warning', 'label' => 'Data Anak kosong'];
            }
            if ($this->tanggal_lahir_anak) {
                $childMonths = self::ageInMonths($this->tanggal_lahir_anak);
                if ($childMonths !== null && $childMonths > 24) {
                    $warnings[] = ['type' => 'danger', 'label' => 'Anak > 24 bln (2 thn)'];
                }
                if ($this->tanggal_lahir && $this->tanggal_lahir_anak->lte($this->tanggal_lahir)) {
                    $warnings[] = ['type' => 'danger', 'label' => 'Tgl lahir anak ≤ ibu'];
                }
            }
        } elseif (in_array($kode, ['batita', 'balita'], true)) {
            if (empty($this->nama_ibu) || empty($this->nik_ibu)) {
                $warnings[] = ['type' => 'warning', 'label' => 'Data Ibu kosong'];
            }
            if ($this->nik_ibu && $this->tanggal_lahir_ibu && preg_match('/^\d{16}$/', (string) $this->nik_ibu)) {
                if (substr((string) $this->nik_ibu, 6, 6) !== self::expectedDobSegmentFrom($this->tanggal_lahir_ibu, 'P')) {
                    $warnings[] = ['type' => 'danger', 'label' => 'NIK Ibu ≠ Tgl Lahir Ibu'];
                }
            }
            if ($months !== null && $months >= 60) {
                $warnings[] = ['type' => 'danger', 'label' => 'Usia ≥ 60 bln (> 59 bln)'];
            }
        }

        return $warnings;
    }
}

