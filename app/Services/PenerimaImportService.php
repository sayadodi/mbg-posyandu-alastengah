<?php

namespace App\Services;

use App\Http\Controllers\PortalController;
use App\Models\KategoriPenerima;
use App\Models\KolomDinamis;
use App\Models\MasterIbu;
use App\Models\NilaiKolomDinamis;
use App\Models\Penerima;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenerimaImportService
{
    public const STANDARD_HEADERS = [
        'no', 'nisn/nik', 'nik', 'nama penerima', 'nama',
        'tanggal lahir', 'tgl lahir', 'jenis kelamin id', 'jenis kelamin', 'jk',
        'jenis penerima', 'jenis penerima id', 'dusun', 'umur', 'usia', 'kategori',
        'hpht', 'lila',
    ];

    public function buildTemplateDownload(KategoriPenerima $kategoriModel): StreamedResponse
    {
        $kolomList = $kategoriModel->kolomAktif();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ucfirst($kategoriModel->kode));

        $headers = ['No', 'NISN/NIK', 'Nama Penerima', 'Tanggal Lahir', 'Jenis Kelamin ID'];
        $sampleRow = [
            1,
            '3513121208210001',
            'Contoh Nama ' . $kategoriModel->nama,
            '2022-05-15',
            in_array($kategoriModel->kode, ['bumil', 'busui'], true) ? 'P' : 'L',
        ];

        if ($kategoriModel->kode === 'bumil') {
            $headers[] = 'HPHT';
            $sampleRow[] = '2026-06-02';
        }
        $headers[] = 'LILA';
        $sampleRow[] = '23.5';

        foreach ($kolomList as $kolom) {
            $headers[] = $kolom->nama_kolom;
            $sampleRow[] = match ($kolom->tipe_data) {
                'date' => '2026-01-15',
                'number' => '15.5',
                'select' => $kolom->opsiList()[0] ?? 'Opsi 1',
                default => 'Contoh isi',
            };
        }

        foreach ($headers as $idx => $label) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $label);
            $sheet->getStyle("{$col}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '059669'],
                ],
            ]);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        foreach ($sampleRow as $idx => $val) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            if ($idx === 1) {
                $sheet->setCellValueExplicit("{$col}2", (string) $val, DataType::TYPE_STRING);
            } else {
                $sheet->setCellValue("{$col}2", $val);
            }
        }

        $filename = "template-import-{$kategoriModel->kode}.xlsx";
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet) {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function loadSpreadsheet(string $filePath): Spreadsheet
    {
        return IOFactory::load($filePath);
    }

    public function isTemplate04Workbook(Spreadsheet $spreadsheet): bool
    {
        $sheet = $spreadsheet->getSheetByName('template') ?? $spreadsheet->getActiveSheet();
        if (! $sheet) {
            return false;
        }

        $marker = strtolower(trim((string) $sheet->getCell('Z1')->getValue()));
        if ($marker === 'template-04') {
            return true;
        }

        $row1 = $sheet->rangeToArray('A1:S1', null, false, false)[0] ?? [];
        $normalized = array_map(fn ($v) => strtolower(trim((string) $v)), $row1);

        return in_array('nama_lengkap', $normalized, true)
            && in_array('identity_code', $normalized, true)
            && in_array('sub_kategori', $normalized, true);
    }

    public function resolveImportSheets(Spreadsheet $spreadsheet, KategoriPenerima $fallbackKategori, bool $importAllSheets): array
    {
        $categoriesByAlias = [];
        foreach (KategoriPenerima::allCached() as $kat) {
            $categoriesByAlias[strtolower($kat->kode)] = $kat;
            $categoriesByAlias[strtolower($kat->nama)] = $kat;
        }

        $matched = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $titleKey = strtolower(trim($sheet->getTitle()));
            if (isset($categoriesByAlias[$titleKey])) {
                $matched[] = [$sheet, $categoriesByAlias[$titleKey]];
            }
        }

        if ($importAllSheets && count($matched) > 1) {
            return $matched;
        }

        $targetSheet = $spreadsheet->getSheetByName(ucfirst($fallbackKategori->kode))
            ?? collect($matched)->first(fn ($pair) => $pair[1]->id === $fallbackKategori->id)[0]
            ?? $spreadsheet->getActiveSheet();

        return [[$targetSheet, $fallbackKategori]];
    }

    public function findMissingDynamicColumns(array $sheetTargets): array
    {
        $missing = [];

        foreach ($sheetTargets as [$sheet, $targetKategori]) {
            $highestRow = $sheet->getHighestDataRow();
            $highestCol = $sheet->getHighestDataColumn();
            $headerInfo = $this->detectHeaderRow($sheet, $highestRow, $highestCol);

            if (! $headerInfo) {
                continue;
            }

            $existingMap = $targetKategori->kolomAktif()
                ->keyBy(fn ($k) => strtolower(trim($k->nama_kolom)));

            foreach ($headerInfo['raw'] as $normalized => $originalName) {
                if (! in_array($normalized, self::STANDARD_HEADERS, true) && ! $existingMap->has($normalized)) {
                    $missing[] = "{$originalName} ({$targetKategori->nama})";
                }
            }
        }

        return array_values(array_unique($missing));
    }

    public function importTemplate04(Spreadsheet $spreadsheet, int $targetDusunId, bool $restrictCrossDusunOverwrite = false): array
    {
        @set_time_limit(120);

        $sheet = $spreadsheet->getSheetByName('template') ?? $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestCol = $sheet->getHighestDataColumn();

        $headerRow = $sheet->rangeToArray("A1:{$highestCol}1", null, false, false)[0] ?? [];
        $headerMap = [];
        foreach ($headerRow as $idx => $colName) {
            $key = strtolower(trim((string) $colName));
            if ($key !== '') {
                $headerMap[$key] = $idx;
            }
        }

        $namaIdx = $headerMap['nama_lengkap'] ?? 0;
        $tglIdx = $headerMap['tanggal_lahir'] ?? 1;
        $genderIdx = $headerMap['gender'] ?? 2;
        $nikAltIdx = $headerMap['nik'] ?? 3;
        $identityIdx = $headerMap['identity_code'] ?? 5;
        $subKatIdx = $headerMap['sub_kategori'] ?? 7;
        $subCodeIdx = $headerMap['subcategory'] ?? 9;
        $hphtIdx = $headerMap['hpht'] ?? 11;
        $namaAnakIdx = $headerMap['nama_anak'] ?? 12;
        $nikAnakIdx = $headerMap['identity_code_anak'] ?? 14;
        $tglAnakIdx = $headerMap['tanggal_lahir_anak'] ?? 15;
        $namaIbuIdx = $headerMap['nama_ibu'] ?? 16;
        $nikIbuIdx = $headerMap['identity_code_ibu'] ?? 18;

        $kategoriMap = KategoriPenerima::allCached()->keyBy('kode');
        $hphtKolomBumil = isset($kategoriMap['bumil'])
            ? KolomDinamis::where('kategori_id', $kategoriMap['bumil']->id)
                ->whereRaw('LOWER(nama_kolom) = ?', ['hpht'])
                ->first()
            : null;

        $totalImported = 0;
        $skippedOtherDusun = 0;
        $perKategoriCounts = [];
        $motherBatch = [];

        DB::transaction(function () use (
            $sheet,
            $highestRow,
            $highestCol,
            $namaIdx,
            $tglIdx,
            $genderIdx,
            $nikAltIdx,
            $identityIdx,
            $subKatIdx,
            $subCodeIdx,
            $hphtIdx,
            $namaAnakIdx,
            $nikAnakIdx,
            $tglAnakIdx,
            $namaIbuIdx,
            $nikIbuIdx,
            $kategoriMap,
            $hphtKolomBumil,
            $targetDusunId,
            $restrictCrossDusunOverwrite,
            &$totalImported,
            &$skippedOtherDusun,
            &$perKategoriCounts,
            &$motherBatch
        ) {
            for ($row = 2; $row <= $highestRow; $row++) {
                $cells = $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, false, false)[0] ?? [];

                $nama = trim((string) ($cells[$namaIdx] ?? ''));
                $nik = preg_replace('/\D/', '', (string) ($cells[$identityIdx] ?? $cells[$nikAltIdx] ?? ''));

                if ($nama === '' || $nik === '' || str_starts_with(strtolower($nama), 'tuliskan ')) {
                    continue;
                }

                if ($restrictCrossDusunOverwrite) {
                    $existingDusunId = Penerima::where('nik', $nik)->value('dusun_id');
                    if ($existingDusunId !== null && (int) $existingDusunId !== $targetDusunId) {
                        $skippedOtherDusun++;
                        continue;
                    }
                }

                $tglLahir = $this->parseDate($cells[$tglIdx] ?? null) ?? '2000-01-01';
                $subKat = strtolower(trim((string) ($cells[$subKatIdx] ?? '')));
                $subCode = strtolower(trim((string) ($cells[$subCodeIdx] ?? '')));

                $kodeKategori = match (true) {
                    str_contains($subKat, 'hamil') || $subCode === 'pos15-ibu-hamil' => 'bumil',
                    str_contains($subKat, 'menyusui') || $subCode === 'pos15-ibu-menyusui' => 'busui',
                    default => Carbon::parse($tglLahir)->age < 3 ? 'batita' : 'balita',
                };

                $targetKategori = $kategoriMap->get($kodeKategori);
                if (! $targetKategori) {
                    continue;
                }

                $jk = strtoupper(trim((string) ($cells[$genderIdx] ?? 'P')));
                if (! in_array($jk, ['L', 'P'], true) || in_array($kodeKategori, ['bumil', 'busui'], true)) {
                    $jk = 'P';
                }

                $hpht = $kodeKategori === 'bumil' ? $this->parseDate($cells[$hphtIdx] ?? null) : null;
                $namaAnak = $kodeKategori === 'busui' ? trim((string) ($cells[$namaAnakIdx] ?? '')) : null;
                $nikAnak = $kodeKategori === 'busui' ? preg_replace('/\D/', '', (string) ($cells[$nikAnakIdx] ?? '')) : null;
                $tglAnak = $kodeKategori === 'busui' ? $this->parseDate($cells[$tglAnakIdx] ?? null) : null;
                $namaIbu = in_array($kodeKategori, ['batita', 'balita'], true) ? trim((string) ($cells[$namaIbuIdx] ?? '')) : null;
                $nikIbu = in_array($kodeKategori, ['batita', 'balita'], true) ? preg_replace('/\D/', '', (string) ($cells[$nikIbuIdx] ?? '')) : null;

                $penerima = Penerima::updateOrCreate(
                    ['nik' => $nik],
                    [
                        'dusun_id' => $targetDusunId,
                        'kategori_id' => $targetKategori->id,
                        'nama' => mb_strtoupper($nama),
                        'tanggal_lahir' => $tglLahir,
                        'jenis_kelamin' => $jk,
                        'hpht' => $hpht,
                        'nama_anak' => $namaAnak !== '' && $namaAnak !== null ? mb_strtoupper($namaAnak) : null,
                        'nik_anak' => $nikAnak !== '' ? $nikAnak : null,
                        'tanggal_lahir_anak' => $tglAnak,
                        'nama_ibu' => $namaIbu !== '' && $namaIbu !== null ? mb_strtoupper($namaIbu) : null,
                        'nik_ibu' => $nikIbu !== '' ? $nikIbu : null,
                    ]
                );

                if ($kodeKategori === 'bumil' && $hphtKolomBumil && $hpht) {
                    NilaiKolomDinamis::updateOrCreate(
                        ['penerima_id' => $penerima->id, 'kolom_id' => $hphtKolomBumil->id],
                        ['nilai' => $hpht]
                    );
                }

                if (in_array($kodeKategori, ['bumil', 'busui'], true)) {
                    $motherBatch[] = [
                        'dusun_id' => $targetDusunId,
                        'nik' => $nik,
                        'nama' => $nama,
                        'tanggal_lahir' => $tglLahir,
                    ];
                } elseif (in_array($kodeKategori, ['batita', 'balita'], true) && $nikIbu && $namaIbu) {
                    $motherBatch[] = [
                        'dusun_id' => $targetDusunId,
                        'nik' => $nikIbu,
                        'nama' => $namaIbu,
                        'tanggal_lahir' => null,
                    ];
                }

                $totalImported++;
                $perKategoriCounts[$targetKategori->nama] = ($perKategoriCounts[$targetKategori->nama] ?? 0) + 1;
            }

            if (! empty($motherBatch)) {
                MasterIbu::bulkSync($motherBatch, $restrictCrossDusunOverwrite ? $targetDusunId : null);
            }
        });

        PortalController::clearPublicStatsCache();

        $summary = collect($perKategoriCounts)
            ->map(fn ($count, $name) => "{$name}: {$count}")
            ->implode(', ');

        return [
            'message' => $summary !== ''
                ? "Berhasil mengimpor {$totalImported} data format Template Posyandu ({$summary})."
                : "Berhasil mengimpor {$totalImported} data format Template Posyandu.",
            'skipped_other_dusun' => $skippedOtherDusun,
        ];
    }

    public function importLegacySheets(array $sheetTargets, int $targetDusunId, bool $autoCreateKolom, bool $restrictCrossDusunOverwrite = false): array
    {
        @set_time_limit(120);

        $totalImported = 0;
        $skippedOtherDusun = 0;
        $perKategoriCounts = [];
        $missingColumns = [];
        $autoCreatedColumns = [];
        $motherBatch = [];

        DB::transaction(function () use (
            $sheetTargets,
            $targetDusunId,
            $autoCreateKolom,
            $restrictCrossDusunOverwrite,
            &$totalImported,
            &$skippedOtherDusun,
            &$perKategoriCounts,
            &$missingColumns,
            &$autoCreatedColumns,
            &$motherBatch
        ) {
            foreach ($sheetTargets as [$sheet, $targetKategori]) {
                $highestRow = $sheet->getHighestDataRow();
                $highestCol = $sheet->getHighestDataColumn();
                $headerInfo = $this->detectHeaderRow($sheet, $highestRow, $highestCol);

                if (! $headerInfo) {
                    continue;
                }

                $headerMap = $headerInfo['map'];
                $kolomList = $targetKategori->kolomAktif();
                $existingMap = $kolomList->keyBy(fn ($k) => strtolower(trim($k->nama_kolom)));
                $maxUrutan = (int) ($kolomList->max('urutan') ?? 0);

                foreach ($headerInfo['raw'] as $normalized => $originalName) {
                    if (in_array($normalized, self::STANDARD_HEADERS, true) || $existingMap->has($normalized)) {
                        continue;
                    }

                    if ($autoCreateKolom) {
                        $maxUrutan++;
                        $newKolom = KolomDinamis::create([
                            'kategori_id' => $targetKategori->id,
                            'nama_kolom' => $originalName,
                            'tipe_data' => $this->guessColumnType($normalized),
                            'wajib' => false,
                            'urutan' => $maxUrutan,
                        ]);
                        $kolomList->push($newKolom);
                        $existingMap->put($normalized, $newKolom);
                        $autoCreatedColumns[] = "{$originalName} ({$targetKategori->nama})";
                    } else {
                        $missingColumns[] = "{$originalName} ({$targetKategori->nama})";
                    }
                }

                $sheetImported = 0;
                $nikIdx = $headerMap['nisn/nik'] ?? $headerMap['nik'] ?? 1;
                $namaIdx = $headerMap['nama penerima'] ?? $headerMap['nama'] ?? 2;
                $tglIdx = $headerMap['tanggal lahir'] ?? $headerMap['tgl lahir'] ?? 3;
                $jkIdx = $headerMap['jenis kelamin id'] ?? $headerMap['jenis kelamin'] ?? $headerMap['jk'] ?? 4;
                $hphtIdx = $headerMap['hpht'] ?? null;
                $lilaIdx = $headerMap['lila'] ?? null;

                for ($row = $headerInfo['row'] + 1; $row <= $highestRow; $row++) {
                    $cells = $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, true, false)[0] ?? [];

                    $nik = trim((string) ($cells[$nikIdx] ?? ''));
                    $nama = trim((string) ($cells[$namaIdx] ?? ''));

                    if ($nik === '' || $nama === '' || in_array(strtolower($nik), ['nisn/nik', 'nik'], true)) {
                        continue;
                    }

                    if ($restrictCrossDusunOverwrite) {
                        $existingDusunId = Penerima::where('nik', $nik)->value('dusun_id');
                        if ($existingDusunId !== null && (int) $existingDusunId !== $targetDusunId) {
                            $skippedOtherDusun++;
                            continue;
                        }
                    }

                    $jk = strtoupper(trim((string) ($cells[$jkIdx] ?? 'P')));
                    if (! in_array($jk, ['L', 'P'], true) || in_array($targetKategori->kode, ['bumil', 'busui'], true)) {
                        $jk = 'P';
                    }

                    $tglLahir = $this->parseDate($cells[$tglIdx] ?? null) ?? '2000-01-01';
                    $hphtVal = ($targetKategori->kode === 'bumil' && $hphtIdx !== null)
                        ? $this->parseDate($cells[$hphtIdx] ?? null)
                        : null;
                    $lilaVal = $lilaIdx !== null ? trim((string) ($cells[$lilaIdx] ?? '')) : '';

                    $penerima = Penerima::updateOrCreate(
                        ['nik' => $nik],
                        [
                            'dusun_id' => $targetDusunId,
                            'kategori_id' => $targetKategori->id,
                            'nama' => $nama,
                            'tanggal_lahir' => $tglLahir,
                            'jenis_kelamin' => $jk,
                            'hpht' => $hphtVal,
                            'lila' => $lilaVal !== '' ? $lilaVal : null,
                        ]
                    );

                    if (in_array($targetKategori->kode, ['bumil', 'busui'], true)) {
                        $motherBatch[] = [
                            'dusun_id' => $targetDusunId,
                            'nik' => $nik,
                            'nama' => $nama,
                            'tanggal_lahir' => $tglLahir,
                        ];
                    }

                    foreach ($kolomList as $kolom) {
                        $key = strtolower(trim($kolom->nama_kolom));
                        if (! isset($headerMap[$key])) {
                            continue;
                        }

                        $val = $cells[$headerMap[$key]] ?? null;
                        $val = $kolom->tipe_data === 'date'
                            ? $this->parseDate($val)
                            : ($val !== null ? trim((string) $val) : null);

                        if ($val !== null && $val !== '') {
                            NilaiKolomDinamis::updateOrCreate(
                                ['penerima_id' => $penerima->id, 'kolom_id' => $kolom->id],
                                ['nilai' => (string) $val]
                            );
                        }
                    }

                    $sheetImported++;
                    $totalImported++;
                }

                if ($sheetImported > 0) {
                    $perKategoriCounts[$targetKategori->nama] = ($perKategoriCounts[$targetKategori->nama] ?? 0) + $sheetImported;
                }
            }

            if (! empty($motherBatch)) {
                MasterIbu::bulkSync($motherBatch, $restrictCrossDusunOverwrite ? $targetDusunId : null);
            }
        });

        PortalController::clearPublicStatsCache();

        $summary = collect($perKategoriCounts)
            ->map(fn ($count, $name) => "{$name}: {$count}")
            ->implode(', ');

        return [
            'message' => $summary !== ''
                ? "Berhasil mengimpor {$totalImported} data ({$summary})."
                : "Berhasil mengimpor {$totalImported} data.",
            'auto_created' => array_unique($autoCreatedColumns),
            'missing' => array_unique($missingColumns),
            'skipped_other_dusun' => $skippedOtherDusun,
        ];
    }

    public function cleanupStaleTempImports(string $tempDir): void
    {
        if (! is_dir($tempDir)) {
            return;
        }

        $cutoff = time() - 7200;
        foreach (glob($tempDir . DIRECTORY_SEPARATOR . '*.xlsx') ?: [] as $file) {
            if (is_file($file) && @filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }

    private function detectHeaderRow($sheet, int $highestRow, string $highestCol): ?array
    {
        $maxScan = min(10, $highestRow);

        for ($row = 1; $row <= $maxScan; $row++) {
            $cells = $sheet->rangeToArray("A{$row}:{$highestCol}{$row}", null, true, false)[0] ?? [];
            $map = [];
            $raw = [];

            foreach ($cells as $idx => $cellVal) {
                $original = trim((string) $cellVal);
                $normalized = strtolower($original);
                if ($normalized !== '') {
                    $map[$normalized] = $idx;
                    $raw[$normalized] = $original;
                }
            }

            if (isset($map['nisn/nik']) || isset($map['nik']) || isset($map['nama penerima']) || isset($map['nama'])) {
                return ['row' => $row, 'map' => $map, 'raw' => $raw];
            }
        }

        return null;
    }

    private function guessColumnType(string $normalizedHeader): string
    {
        if (str_contains($normalizedHeader, 'hpht') || str_contains($normalizedHeader, 'tgl') || str_contains($normalizedHeader, 'tanggal') || str_contains($normalizedHeader, 'date')) {
            return 'date';
        }

        if (str_contains($normalizedHeader, 'lila') || str_contains($normalizedHeader, 'berat') || str_contains($normalizedHeader, 'tinggi') || str_contains($normalizedHeader, 'lingkar') || in_array($normalizedHeader, ['bb', 'tb'], true)) {
            return 'number';
        }

        return 'text';
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $str = ltrim(trim((string) $value), "'");
        if ($str === '') {
            return null;
        }

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $str)) {
            try {
                return Carbon::createFromFormat('d/m/Y', $str)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
