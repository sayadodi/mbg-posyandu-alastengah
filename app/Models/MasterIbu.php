<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterIbu extends Model
{
    protected $table = 'master_ibu';

    protected $fillable = [
        'dusun_id',
        'nik',
        'nama',
        'tanggal_lahir',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class, 'dusun_id');
    }

    public function hasInvalidNik(): bool
    {
        $nik = (string) $this->nik;
        if (! preg_match('/^\d{16}$/', $nik)) {
            return true;
        }

        if ($this->tanggal_lahir) {
            $expected = Penerima::expectedDobSegmentFrom($this->tanggal_lahir, 'P');

            return substr($nik, 6, 6) !== $expected;
        }

        $dd = (int) substr($nik, 6, 2);
        $mm = (int) substr($nik, 8, 2);

        return $dd < 41 || $dd > 71 || $mm < 1 || $mm > 12;
    }

    public static function syncFromData(int $dusunId, ?string $nik, ?string $nama, ?string $tanggalLahir = null, bool $restrictCrossDusunOverwrite = false): void
    {
        $cleanNik = preg_replace('/\D/', '', (string) $nik);
        $cleanNama = trim((string) $nama);

        if (strlen($cleanNik) !== 16 || $cleanNama === '') {
            return;
        }

        $existing = self::where('nik', $cleanNik)->first();
        if ($existing) {
            if ($restrictCrossDusunOverwrite && (int) $existing->dusun_id !== $dusunId) {
                return;
            }

            $existing->update([
                'dusun_id' => $dusunId,
                'nama' => mb_strtoupper($cleanNama),
                'tanggal_lahir' => $tanggalLahir ?: $existing->tanggal_lahir,
            ]);

            return;
        }

        self::create([
            'dusun_id' => $dusunId,
            'nik' => $cleanNik,
            'nama' => mb_strtoupper($cleanNama),
            'tanggal_lahir' => $tanggalLahir ?: null,
        ]);
    }

    /**
     * Sinkronisasi massal berkecepatan tinggi untuk ribuan data (chunked upsert).
     * Mempertahankan tanggal_lahir lama jika data baru tidak menyertakan tanggal_lahir.
     *
     * @param  array<int, array{dusun_id: int, nik: ?string, nama: ?string, tanggal_lahir: ?string}>  $records
     */
    public static function bulkSync(array $records, ?int $scopedDusunId = null): int
    {
        $deduped = [];
        foreach ($records as $rec) {
            $cleanNik = preg_replace('/\D/', '', (string) ($rec['nik'] ?? ''));
            $cleanNama = trim((string) ($rec['nama'] ?? ''));
            if (strlen($cleanNik) !== 16 || $cleanNama === '') {
                continue;
            }

            $tgl = ! empty($rec['tanggal_lahir']) ? (string) $rec['tanggal_lahir'] : null;
            if (isset($deduped[$cleanNik])) {
                $deduped[$cleanNik]['dusun_id'] = (int) $rec['dusun_id'];
                $deduped[$cleanNik]['nama'] = mb_strtoupper($cleanNama);
                if ($tgl !== null) {
                    $deduped[$cleanNik]['tanggal_lahir'] = $tgl;
                }
            } else {
                $deduped[$cleanNik] = [
                    'dusun_id' => (int) $rec['dusun_id'],
                    'nik' => $cleanNik,
                    'nama' => mb_strtoupper($cleanNama),
                    'tanggal_lahir' => $tgl,
                ];
            }
        }

        if (empty($deduped)) {
            return 0;
        }

        $now = now();
        $processed = 0;

        foreach (array_chunk($deduped, 500, true) as $chunk) {
            $existingRows = self::whereIn('nik', array_keys($chunk))
                ->get(['nik', 'dusun_id', 'tanggal_lahir'])
                ->keyBy('nik');

            $upsertRows = [];
            foreach ($chunk as $nik => $row) {
                $existing = $existingRows->get($nik);
                if ($scopedDusunId !== null && $existing && (int) $existing->dusun_id !== $scopedDusunId) {
                    continue;
                }

                $finalDate = $row['tanggal_lahir']
                    ?? ($existing?->tanggal_lahir ? $existing->tanggal_lahir->format('Y-m-d') : null);

                $upsertRows[] = [
                    'dusun_id' => $row['dusun_id'],
                    'nik' => $nik,
                    'nama' => $row['nama'],
                    'tanggal_lahir' => $finalDate,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (! empty($upsertRows)) {
                self::upsert($upsertRows, ['nik'], ['dusun_id', 'nama', 'tanggal_lahir', 'updated_at']);
                $processed += count($upsertRows);
            }
        }

        return $processed;
    }
}
