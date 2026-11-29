<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\KolomDinamis;
use App\Models\Penerima;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportController extends Controller
{
    public function index(Request $request)
    {
        $scopedDusunId = $this->resolveScopedDusunId($request);

        $dusunList = Dusun::query()
            ->when($scopedDusunId, fn ($q) => $q->where('id', $scopedDusunId))
            ->orderBy('nama')
            ->get();
        $kategoriList = KategoriPenerima::allCached();

        $selectedDusunId = $scopedDusunId
            ?? ($request->filled('dusun_id') ? (int) $request->query('dusun_id') : $dusunList->first()?->id);

        $totalFiltered = 0;
        $dangerCount = 0;
        $warningCount = 0;
        $dangerByCategory = [];

        if ($selectedDusunId) {
            $kategoriById = $kategoriList->keyBy('id');
            $cursor = $this->baseQuery($request, $selectedDusunId)
                ->select([
                    'id', 'kategori_id', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'hpht',
                    'nama_anak', 'nik_anak', 'tanggal_lahir_anak',
                    'nama_ibu', 'nik_ibu', 'tanggal_lahir_ibu',
                ])
                ->cursor();

            foreach ($cursor as $item) {
                $totalFiltered++;
                $kat = $kategoriById->get($item->kategori_id);
                if (! $kat) {
                    continue;
                }
                $severity = $item->validationSeverity($kat->kode);
                if ($severity === 'danger') {
                    $dangerCount++;
                    if (! isset($dangerByCategory[$kat->kode])) {
                        $dangerByCategory[$kat->kode] = [
                            'kode' => $kat->kode,
                            'nama' => $kat->nama,
                            'count' => 0,
                        ];
                    }
                    $dangerByCategory[$kat->kode]['count']++;
                } elseif ($severity === 'warning') {
                    $warningCount++;
                }
            }
        }

        $validationSummary = [
            'danger' => $dangerCount,
            'warning' => $warningCount,
            'danger_by_category' => array_values($dangerByCategory),
        ];

        return view('export.index', compact(
            'dusunList',
            'kategoriList',
            'totalFiltered',
            'selectedDusunId',
            'validationSummary'
        ));
    }

    public function excel(Request $request)
    {
        $format = $request->query('format', 'template04');
        if ($format === 'laporan') {
            return $this->exportLaporanExcel($request);
        }

        return $this->exportTemplate04Excel($request);
    }

    private function resolveRequiredDusun(Request $request): ?Dusun
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');

            return Dusun::findOrFail($user->dusun_id);
        }

        $dusunId = $request->query('dusun_id');
        if (! $dusunId) {
            return null;
        }

        return Dusun::find($dusunId);
    }

    private function exportTemplate04Excel(Request $request)
    {
        $dusun = $this->resolveRequiredDusun($request);
        if (! $dusun) {
            return redirect()
                ->route('export.index', array_filter([
                    'kategori_id' => $request->query('kategori_id'),
                    'jenis_kelamin' => $request->query('jenis_kelamin'),
                ]))
                ->with('error', 'Export laporan wajib memilih satu Dusun terlebih dahulu.');
        }

        $dusunNama = $dusun->nama;
        @set_time_limit(120);

        $hphtKolomIds = KolomDinamis::whereRaw('LOWER(nama_kolom) = ?', ['hpht'])->pluck('id');
        $kategoriCodeMap = KategoriPenerima::pluck('kode', 'id');

        $query = $this->baseQuery($request, $dusun->id)
            ->orderBy('kategori_id')
            ->orderBy('id');

        if ($hphtKolomIds->isNotEmpty()) {
            $query->with(['nilaiKolom' => fn ($q) => $q->whereIn('kolom_id', $hphtKolomIds)]);
        }

        $templatePath = base_path('docs/template-import-penerima-manfaat-posyandu.xlsx');
        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        $runToken = bin2hex(random_bytes(8));
        $tempOut = $tmpDir . DIRECTORY_SEPARATOR . "mbg_t04_out_{$runToken}.xlsx";
        copy($templatePath, $tempOut);

        $zip = new \ZipArchive();
        if ($zip->open($tempOut) !== true) {
            @unlink($tempOut);
            abort(500, 'Gagal membuka file template Excel resmi.');
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $row2EndPos = strpos($sheetXml, '</row>', strpos($sheetXml, '<row r="2"'));
        $sheetDataEndPos = strpos($sheetXml, '</sheetData>');

        if ($row2EndPos === false || $sheetDataEndPos === false) {
            $zip->close();
            @unlink($tempOut);
            abort(500, 'Struktur sheet1.xml template tidak valid.');
        }

        $prefix = substr($sheetXml, 0, $row2EndPos + 6);
        $suffix = substr($sheetXml, $sheetDataEndPos);
        unset($sheetXml);

        $xmlTmpPath = $tmpDir . DIRECTORY_SEPARATOR . "mbg_sheet1_{$runToken}.xml";
        $stream = fopen($xmlTmpPath, 'wb');
        if ($stream === false) {
            $zip->close();
            @unlink($tempOut);
            abort(500, 'Gagal menyiapkan file sementara untuk export Excel.');
        }
        fwrite($stream, $prefix);
        unset($prefix);

        $rowNum = 3;
        $hasRows = false;

        $xmlEsc = static fn (string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $inlineCell = static fn (string $ref, int $style, string $value): string =>
            '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t>' . $xmlEsc($value) . '</t></is></c>';
        $numCell = static fn (string $ref, int $style, float|int $value): string =>
            '<c r="' . $ref . '" s="' . $style . '"><v>' . $value . '</v></c>';

        $buildIjk = static function (int $r, string $dobStr, string $subCode, string $upperNama) use ($xmlEsc): string {
            if ($r === 3) {
                return '<c r="I3" s="7" t="str" cm="1"><f t="array" ref="I3:I10000">IF(B3:B10000="", "", "\'"&amp;TEXT(B3:B10000, "DD/MM/YYYY"))</f><v>' . $xmlEsc($dobStr) . '</v></c>'
                    . '<c r="J3" s="7" t="str" cm="1"><f t="array" ref="J3:J10000">IF(H3:H10000="", "", INDEX(subcategory!$A:$A, MATCH(H3:H10000, subcategory!$D:$D, 0)))</f><v>' . $xmlEsc($subCode) . '</v></c>'
                    . '<c r="K3" s="7" t="str" cm="1"><f t="array" ref="K3:K10000">IF(A3:A10000="", "", UPPER(A3:A10000))</f><v>' . $xmlEsc($upperNama) . '</v></c>';
            }

            return '<c r="I' . $r . '" s="7" t="str"><v>' . $xmlEsc($dobStr) . '</v></c>'
                . '<c r="J' . $r . '" s="7" t="str"><v>' . $xmlEsc($subCode) . '</v></c>'
                . '<c r="K' . $r . '" s="7" t="str"><v>' . $xmlEsc($upperNama) . '</v></c>';
        };

        // Stream data dengan chunk/cursor agar 10.000+ baris tetap hemat RAM
        $writeRow = static function (Penerima $row) use (
            &$rowNum,
            &$hasRows,
            $stream,
            $kategoriCodeMap,
            $hphtKolomIds,
            $inlineCell,
            $numCell,
            $buildIjk
        ): void {
            $hasRows = true;
            $kode = $kategoriCodeMap[$row->kategori_id] ?? 'balita';
            [$subKategoriLabel, $subKategoriCode] = match ($kode) {
                'bumil' => ['POS - Ibu Hamil', 'pos15-ibu-hamil'],
                'busui' => ['POS - Ibu Menyusui', 'pos15-ibu-menyusui'],
                default => ['POS - Balita', 'pos15-balita'],
            };

            $upperNama = self::sanitizeSpreadsheetText(mb_strtoupper($row->nama));
            $dobStr = $row->tanggal_lahir ? "'" . $row->tanggal_lahir->format('d/m/Y') : '';

            $cells = $inlineCell("A{$rowNum}", 4, $upperNama);
            if ($row->tanggal_lahir) {
                $cells .= $numCell("B{$rowNum}", 9, (int) floor(ExcelDate::PHPToExcel($row->tanggal_lahir)));
            }
            $cells .= $inlineCell("C{$rowNum}", 5, $row->jenis_kelamin);
            $cells .= $inlineCell("E{$rowNum}", 6, 'nik');
            $cells .= $inlineCell("F{$rowNum}", 6, (string) $row->nik);
            $cells .= $inlineCell("G{$rowNum}", 5, 'POS');
            $cells .= $inlineCell("H{$rowNum}", 5, $subKategoriLabel);
            $cells .= $buildIjk($rowNum, $dobStr, $subKategoriCode, $upperNama);

            if ($kode === 'bumil') {
                $hphtDate = $row->hpht;
                if (! $hphtDate && $hphtKolomIds->isNotEmpty() && $row->relationLoaded('nilaiKolom')) {
                    $rawHpht = $row->nilaiKolom->first()?->nilai;
                    if ($rawHpht) {
                        try {
                            $hphtDate = Carbon::parse($rawHpht);
                        } catch (\Throwable) {
                            $hphtDate = null;
                        }
                    }
                }
                if ($hphtDate) {
                    $cells .= $numCell("L{$rowNum}", 9, (int) floor(ExcelDate::PHPToExcel($hphtDate)));
                }
            } elseif ($kode === 'busui') {
                if ($row->nama_anak) {
                    $cells .= $inlineCell("M{$rowNum}", 4, self::sanitizeSpreadsheetText(mb_strtoupper($row->nama_anak)));
                }
                if ($row->nama_anak || $row->nik_anak) {
                    $cells .= $inlineCell("N{$rowNum}", 6, 'nik');
                }
                if ($row->nik_anak) {
                    $cells .= $inlineCell("O{$rowNum}", 6, (string) $row->nik_anak);
                }
                if ($row->tanggal_lahir_anak) {
                    $cells .= $numCell("P{$rowNum}", 9, (int) floor(ExcelDate::PHPToExcel($row->tanggal_lahir_anak)));
                }
            } else {
                if ($row->nama_ibu) {
                    $cells .= $inlineCell("Q{$rowNum}", 4, self::sanitizeSpreadsheetText(mb_strtoupper($row->nama_ibu)));
                }
                if ($row->nama_ibu || $row->nik_ibu) {
                    $cells .= $inlineCell("R{$rowNum}", 6, 'nik');
                }
                if ($row->nik_ibu) {
                    $cells .= $inlineCell("S{$rowNum}", 6, (string) $row->nik_ibu);
                }
            }

            fwrite($stream, '<row r="' . $rowNum . '" spans="1:26" ht="15.75">' . $cells . '</row>');
            $rowNum++;
        };

        if ($hphtKolomIds->isNotEmpty()) {
            $query->chunk(500, function ($chunk) use ($writeRow) {
                foreach ($chunk as $row) {
                    $writeRow($row);
                }
            });
        } else {
            foreach ($query->cursor() as $row) {
                $writeRow($row);
            }
        }

        if (! $hasRows) {
            fwrite($stream, '<row r="3" spans="1:26" ht="15.75">' . $buildIjk(3, '', '', '') . '</row>');
        }

        fwrite($stream, $suffix);
        fclose($stream);
        unset($suffix);

        $zip->addFile($xmlTmpPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($xmlTmpPath);

        $filename = $this->buildExportFilename($dusunNama, 'xlsx');

        return response()->download($tempOut, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function exportLaporanExcel(Request $request)
    {
        $dusun = $this->resolveRequiredDusun($request);
        if (! $dusun) {
            return redirect()
                ->route('export.index', array_filter([
                    'kategori_id' => $request->query('kategori_id'),
                    'jenis_kelamin' => $request->query('jenis_kelamin'),
                ]))
                ->with('error', 'Export laporan wajib memilih satu Dusun terlebih dahulu.');
        }

        $dusunId = $dusun->id;
        $dusunNama = $dusun->nama;
        $kategoriId = $request->query('kategori_id');
        $jk = $request->query('jenis_kelamin');
        @set_time_limit(120);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $categories = $kategoriId
            ? KategoriPenerima::where('id', $kategoriId)->get()
            : KategoriPenerima::orderBy('id')->get();

        // 1 query tunggal untuk semua baris yang dibutuhkan (menghindari query ganda Master + per-kategori)
        $allRows = Penerima::with(['dusun', 'kategori', 'nilaiKolom'])
            ->where('dusun_id', $dusunId)
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->when(in_array($jk, ['L', 'P'], true), fn ($q) => $q->where('jenis_kelamin', $jk))
            ->orderBy('kategori_id')
            ->orderBy('id')
            ->get();

        $rowsByCategory = $allRows->groupBy('kategori_id');

        if (! $kategoriId) {
            $masterSheet = $spreadsheet->createSheet();
            $masterSheet->setTitle('Master');
            $this->populateSheet($masterSheet, $allRows, collect(), "DATA MASTER PENERIMA MBG — {$dusunNama}", true);
        }

        foreach ($categories as $kategori) {
            $kolomList = $kategori->kolomAktif();
            $rows = $rowsByCategory->get($kategori->id, collect());

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(ucfirst($kategori->kode));
            $this->populateSheet(
                $sheet,
                $rows,
                $kolomList,
                strtoupper("DATA {$kategori->nama} PENERIMA MBG — {$dusunNama}"),
                false
            );
        }

        $spreadsheet->setActiveSheetIndex(0);

        $filename = $this->buildExportFilename($dusunNama, 'xlsx');
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet) {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function pdf(Request $request)
    {
        $dusun = $this->resolveRequiredDusun($request);
        if (! $dusun) {
            return redirect()
                ->route('export.index', array_filter([
                    'kategori_id' => $request->query('kategori_id'),
                    'jenis_kelamin' => $request->query('jenis_kelamin'),
                ]))
                ->with('error', 'Export laporan PDF wajib memilih satu Dusun terlebih dahulu.');
        }

        $dusunId = $dusun->id;
        $dusunNama = $dusun->nama;
        $kategoriId = $request->query('kategori_id');
        $jk = $request->query('jenis_kelamin');
        @set_time_limit(120);

        $hphtKolomIds = KolomDinamis::whereRaw('LOWER(nama_kolom) = ?', ['hpht'])->pluck('id');
        $categories = $kategoriId
            ? KategoriPenerima::where('id', $kategoriId)->get()
            : KategoriPenerima::allCached();

        $allRows = Penerima::query()
            ->when($hphtKolomIds->isNotEmpty(), fn ($q) => $q->with(['nilaiKolom' => fn ($nq) => $nq->whereIn('kolom_id', $hphtKolomIds)]))
            ->where('dusun_id', $dusunId)
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->when(in_array($jk, ['L', 'P'], true), fn ($q) => $q->where('jenis_kelamin', $jk))
            ->orderBy('kategori_id')
            ->orderBy('id')
            ->get();

        $rowsByCategory = $allRows->groupBy('kategori_id');
        $sections = [];
        $grandTotal = $allRows->count();

        foreach ($categories as $kategori) {
            $subKategoriLabel = match ($kategori->kode) {
                'bumil' => 'POS - Ibu Hamil',
                'busui' => 'POS - Ibu Menyusui',
                default => 'POS - Balita',
            };

            $mappedRows = $rowsByCategory->get($kategori->id, collect())->map(function (Penerima $row) use ($kategori, $hphtKolomIds, $subKategoriLabel) {
                $hphtDate = $row->hpht;
                if ($kategori->kode === 'bumil' && ! $hphtDate && $hphtKolomIds->isNotEmpty() && $row->relationLoaded('nilaiKolom')) {
                    $rawHpht = $row->nilaiKolom->first()?->nilai;
                    if ($rawHpht) {
                        try {
                            $hphtDate = Carbon::parse($rawHpht);
                        } catch (\Throwable) {
                            $hphtDate = null;
                        }
                    }
                }

                return [
                    'nama_lengkap' => mb_strtoupper((string) $row->nama),
                    'tanggal_lahir' => $row->tanggal_lahir?->format('d/m/Y') ?? '-',
                    'gender' => (string) $row->jenis_kelamin,
                    'identity_code' => (string) $row->nik,
                    'kategori' => 'POS',
                    'sub_kategori' => $subKategoriLabel,
                    'hpht' => $hphtDate?->format('d/m/Y') ?? '-',
                    'nama_anak' => $row->nama_anak ? mb_strtoupper((string) $row->nama_anak) : '-',
                    'nik_anak' => $row->nik_anak ?: '-',
                    'tanggal_lahir_anak' => $row->tanggal_lahir_anak?->format('d/m/Y') ?? '-',
                    'nama_ibu' => $row->nama_ibu ? mb_strtoupper((string) $row->nama_ibu) : '-',
                    'nik_ibu' => $row->nik_ibu ?: '-',
                ];
            });

            $sections[] = [
                'kategori' => $kategori,
                'subKategoriLabel' => $subKategoriLabel,
                'rows' => $mappedRows,
            ];
        }

        $pdf = Pdf::loadView('export.pdf', [
            'sections' => $sections,
            'dusunNama' => $dusunNama,
            'grandTotal' => $grandTotal,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y, H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($this->buildExportFilename($dusunNama, 'pdf'));
    }

    private function buildExportFilename(string $dusunNama, string $extension): string
    {
        $cleanDusun = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[\\\\\/:*?"<>|%]+/', ' ', Str::ascii($dusunNama))));
        if ($cleanDusun === '') {
            $cleanDusun = 'Posyandu';
        }

        $dusunLabel = Str::startsWith(mb_strtolower($cleanDusun), ['dusun ', 'posyandu '])
            ? $cleanDusun
            : 'Dusun ' . $cleanDusun;

        $tanggalIndo = now()->locale('id')->translatedFormat('d F Y');

        return "Laporan Penerima MBG Posyandu Desa Alastengah - {$dusunLabel} - {$tanggalIndo}.{$extension}";
    }

    private function resolveScopedDusunId(Request $request): ?int
    {
        $user = $request->user();

        return $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;
    }

    private function baseQuery(Request $request, ?int $scopedDusunId = null)
    {
        $effectiveDusunId = $scopedDusunId ?? $request->query('dusun_id');

        return Penerima::query()
            ->when($effectiveDusunId, fn ($q, $id) => $q->where('dusun_id', $id))
            ->when($request->query('kategori_id'), fn ($q, $id) => $q->where('kategori_id', $id))
            ->when(
                in_array($request->query('jenis_kelamin'), ['L', 'P'], true),
                fn ($q) => $q->where('jenis_kelamin', $request->query('jenis_kelamin'))
            );
    }

    private function populateSheet($sheet, $rows, $kolomList, string $title, bool $includeDusunAndCategory): void
    {
        $isBumilSheet = ! $includeDusunAndCategory && str_contains(strtoupper($title), 'HAMIL');
        $headers = ['No', 'NISN/NIK', 'Nama Penerima', 'Tanggal Lahir', 'Jenis Kelamin', 'Jenis Penerima'];
        if ($includeDusunAndCategory) {
            $headers[] = 'Dusun';
        }
        if ($includeDusunAndCategory || $isBumilSheet) {
            $headers[] = 'HPHT';
        }
        $headers[] = 'LILA';
        foreach ($kolomList as $kolom) {
            $headers[] = $kolom->nama_kolom;
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A2', 'Dicetak pada: ' . now()->format('d/m/Y H:i'));
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $headerRowIndex = 4;
        foreach ($headers as $idx => $headerText) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRowIndex}", $headerText);
        }

        $sheet->getStyle("A{$headerRowIndex}:{$lastCol}{$headerRowIndex}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);

        $rowIndex = $headerRowIndex + 1;
        foreach ($rows as $i => $item) {
            $col = 1;
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col++) . $rowIndex, $i + 1);
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                (string) $item->nik,
                DataType::TYPE_STRING
            );
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                self::sanitizeSpreadsheetText($item->nama),
                DataType::TYPE_STRING
            );
            $sheet->setCellValue(
                Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                $item->tanggal_lahir?->format('Y-m-d') ?? ''
            );
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col++) . $rowIndex, $item->jenis_kelamin);
            $sheet->setCellValue(
                Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                ucfirst($item->kategori?->kode ?? '')
            );

            if ($includeDusunAndCategory) {
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                    self::sanitizeSpreadsheetText($item->dusun?->nama ?? ''),
                    DataType::TYPE_STRING
                );
            }
            if ($includeDusunAndCategory || $isBumilSheet) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($col++) . $rowIndex, $item->hpht?->format('Y-m-d') ?? '');
            }
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col++) . $rowIndex, $item->lila ?? '');

            foreach ($kolomList as $kolom) {
                $rawVal = (string) ($item->nilaiUntukKolom($kolom->id) ?? '');
                $safeVal = $kolom->tipe_data === 'number'
                    ? $rawVal
                    : self::sanitizeSpreadsheetText($rawVal);
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($col++) . $rowIndex,
                    $safeVal,
                    DataType::TYPE_STRING
                );
            }

            $rowIndex++;
        }

        if ($rows->isNotEmpty()) {
            $lastDataRow = $rowIndex - 1;
            $sheet->getStyle("A5:{$lastCol}{$lastDataRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
            ]);
        }

        $sheet->setCellValue("A{$rowIndex}", "Total Penerima: {$rows->count()}");
        $sheet->mergeCells("A{$rowIndex}:{$lastCol}{$rowIndex}");
        $sheet->getStyle("A{$rowIndex}")->getFont()->setBold(true);

        for ($c = 1; $c <= count($headers); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
    }

    /**
     * Cegah Excel Formula Injection (CWE-1236) dengan menetralkan karakter awalan berbahaya (=, +, -, @, tab, CR).
     */
    public static function sanitizeSpreadsheetText(?string $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && preg_match('/^[\=\+\-\@\t\r]/', $text)) {
            return "'" . $text;
        }

        return $text;
    }
}
