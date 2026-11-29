<?php

namespace App\Services;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\MasterIbu;
use App\Models\Penerima;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use ZipArchive;

class DatabaseBackupService
{
    public const DAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function storageDir(): string
    {
        $dir = (string) config('backup.storage_dir', storage_path('app/private/backups'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }

        return $dir;
    }

    public function scheduleFile(): string
    {
        $path = (string) config('backup.schedule_file', storage_path('app/private/backup-schedule.json'));
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }

        return $path;
    }

    /**
     * @return array{
     *   enabled: bool,
     *   frequency: string,
     *   time: string,
     *   day_of_week: int,
     *   last_backup_at: ?string,
     *   last_backup_trigger: ?string,
     *   last_backup_file: ?string,
     *   last_backup_size: ?string,
     *   last_auto_run_date: ?string
     * }
     */
    public function getSchedule(): array
    {
        $defaults = [
            'enabled' => true,
            'frequency' => 'daily',
            'time' => '02:00',
            'day_of_week' => 0,
            'last_backup_at' => null,
            'last_backup_trigger' => null,
            'last_backup_file' => null,
            'last_backup_size' => null,
            'last_auto_run_date' => null,
            'last_tick_at' => null,
        ];

        $file = $this->scheduleFile();
        if (! is_file($file)) {
            return $defaults;
        }

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $merged = array_merge($defaults, $decoded);
        $merged['enabled'] = (bool) $merged['enabled'];
        $merged['frequency'] = in_array($merged['frequency'], ['daily', 'weekly'], true)
            ? $merged['frequency']
            : 'daily';
        $merged['time'] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $merged['time'])
            ? (string) $merged['time']
            : '02:00';
        $merged['day_of_week'] = max(0, min(6, (int) $merged['day_of_week']));

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $patch
     */
    public function saveSchedule(array $patch): array
    {
        $current = $this->getSchedule();
        $next = array_merge($current, $patch);
        $next['enabled'] = (bool) $next['enabled'];
        $next['frequency'] = in_array($next['frequency'], ['daily', 'weekly'], true)
            ? $next['frequency']
            : 'daily';
        $next['time'] = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $next['time'])
            ? (string) $next['time']
            : '02:00';
        $next['day_of_week'] = max(0, min(6, (int) $next['day_of_week']));

        $file = $this->scheduleFile();
        file_put_contents($file, json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        @chmod($file, 0600);

        return $next;
    }

    public function isAutoBackupDue(?Carbon $now = null): bool
    {
        $schedule = $this->getSchedule();
        if (! $schedule['enabled']) {
            return false;
        }

        $wibNow = ($now ? $now->copy() : now())->timezone('Asia/Jakarta');
        $today = $wibNow->format('Y-m-d');

        if ($schedule['last_auto_run_date'] === $today) {
            return false;
        }

        if ($schedule['frequency'] === 'weekly' && (int) $wibNow->dayOfWeek !== (int) $schedule['day_of_week']) {
            return false;
        }

        return $wibNow->format('H:i') >= $schedule['time'];
    }

    public function recordCronHeartbeat(): void
    {
        $this->saveSchedule([
            'last_tick_at' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
        ]);
    }

    /**
     * Buat backup database (.sql) lalu bungkus dalam file .zip terkunci sandi (AES-256).
     *
     * @return array{
     *   path: string,
     *   filename: string,
     *   size_bytes: int,
     *   size_human: string,
     *   encrypted: bool,
     *   created_at: string,
     *   trigger: string,
     *   stats: array<string, int>
     * }
     */
    public function createEncryptedBackup(string $trigger = 'manual'): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $wibNow = now()->timezone('Asia/Jakarta');
        $stamp = $wibNow->format('Y-m-d_His');
        $dir = $this->storageDir();
        $sqlEntryName = "mbg_alastengah_{$stamp}.sql";
        $tempSqlPath = $dir . DIRECTORY_SEPARATOR . ".tmp_{$stamp}_" . bin2hex(random_bytes(4)) . '.sql';
        $zipFilename = "mbg_alastengah_{$stamp}.zip";
        $zipPath = $dir . DIRECTORY_SEPARATOR . $zipFilename;

        try {
            $this->dumpDatabaseToSqlFile($tempSqlPath, $wibNow);

            $zip = new ZipArchive();
            $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($opened !== true) {
                throw new RuntimeException("Gagal membuat arsip ZIP backup (kode {$opened}).");
            }

            if (! $zip->addFile($tempSqlPath, $sqlEntryName)) {
                $zip->close();
                throw new RuntimeException('Gagal menambahkan file SQL ke arsip ZIP.');
            }

            $zipPassword = (string) config('backup.zip_password', '');
            $encrypted = false;
            if ($zipPassword !== '') {
                $method = (defined('ZipArchive::EM_AES_256') && ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256))
                    ? ZipArchive::EM_AES_256
                    : ZipArchive::EM_TRAD_PKWARE;

                if (! $zip->setEncryptionName($sqlEntryName, $method, $zipPassword)) {
                    $zip->close();
                    throw new RuntimeException('Gagal mengenkripsi arsip ZIP backup.');
                }
                $encrypted = true;
            }

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyimpan arsip ZIP backup.');
            }

            @chmod($zipPath, 0600);
        } catch (\Throwable $e) {
            @unlink($zipPath);
            throw $e;
        } finally {
            if (is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
        }

        $sizeBytes = (int) (@filesize($zipPath) ?: 0);
        $sizeHuman = $this->formatBytes($sizeBytes);
        $stats = $this->collectStats();

        $schedulePatch = [
            'last_backup_at' => $wibNow->format('d/m/Y H:i') . ' WIB',
            'last_backup_trigger' => $trigger,
            'last_backup_file' => $zipFilename,
            'last_backup_size' => $sizeHuman,
        ];
        if ($trigger === 'otomatis') {
            $schedulePatch['last_auto_run_date'] = $wibNow->format('Y-m-d');
        }
        $this->saveSchedule($schedulePatch);

        $this->pruneOldBackups();

        return [
            'path' => $zipPath,
            'filename' => $zipFilename,
            'size_bytes' => $sizeBytes,
            'size_human' => $sizeHuman,
            'encrypted' => $encrypted,
            'created_at' => $wibNow->format('d/m/Y H:i') . ' WIB',
            'trigger' => $trigger,
            'stats' => $stats,
        ];
    }

    /**
     * @return array<int, array{path: string, filename: string, size_human: string, modified_at: string}>
     */
    public function listBackups(int $limit = 5): array
    {
        $dir = $this->storageDir();
        $files = glob($dir . DIRECTORY_SEPARATOR . 'mbg_alastengah_*.zip') ?: [];

        usort($files, static fn (string $a, string $b) => (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0));

        $result = [];
        foreach (array_slice($files, 0, max(1, $limit)) as $file) {
            $mtime = @filemtime($file) ?: time();
            $result[] = [
                'path' => $file,
                'filename' => basename($file),
                'size_human' => $this->formatBytes((int) (@filesize($file) ?: 0)),
                'modified_at' => Carbon::createFromTimestamp($mtime, 'Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            ];
        }

        return $result;
    }

    public function pruneOldBackups(): int
    {
        $retentionDays = max(1, (int) config('backup.retention_days', 30));
        $cutoff = time() - ($retentionDays * 86400);
        $dir = $this->storageDir();
        $files = array_merge(
            glob($dir . DIRECTORY_SEPARATOR . 'mbg_alastengah_*.zip') ?: [],
            glob($dir . DIRECTORY_SEPARATOR . 'mbg_*.sql.gz') ?: []
        );

        $deleted = 0;
        foreach ($files as $file) {
            if (is_file($file) && (@filemtime($file) ?: time()) < $cutoff) {
                if (@unlink($file)) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * @return array<string, int>
     */
    public function collectStats(): array
    {
        $counts = ['bumil' => 0, 'busui' => 0, 'batita' => 0, 'balita' => 0];
        $kodeById = KategoriPenerima::allCached()->pluck('kode', 'id');

        $rows = Penerima::query()
            ->selectRaw('kategori_id, COUNT(*) as total')
            ->groupBy('kategori_id')
            ->pluck('total', 'kategori_id');

        foreach ($rows as $katId => $total) {
            $kode = $kodeById[$katId] ?? null;
            if ($kode !== null && array_key_exists($kode, $counts)) {
                $counts[$kode] = (int) $total;
            }
        }

        return [
            'total_penerima' => array_sum($counts),
            'bumil' => $counts['bumil'],
            'busui' => $counts['busui'],
            'batita' => $counts['batita'],
            'balita' => $counts['balita'],
            'master_ibu' => MasterIbu::count(),
            'dusun' => Dusun::count(),
            'users' => User::where('role', '!=', 'developer')->count(),
        ];
    }

    public function formatScheduleSummary(?array $schedule = null): string
    {
        $s = $schedule ?? $this->getSchedule();
        if (! $s['enabled']) {
            return 'Nonaktif';
        }

        if ($s['frequency'] === 'weekly') {
            $dayName = self::DAY_NAMES[$s['day_of_week']] ?? 'Minggu';

            return "Aktif — Mingguan (Setiap {$dayName}, {$s['time']} WIB)";
        }

        return "Aktif — Setiap Hari ({$s['time']} WIB)";
    }

    private function dumpDatabaseToSqlFile(string $targetPath, Carbon $wibNow): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $handle = fopen($targetPath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file sementara untuk backup SQL.');
        }

        try {
            $dbName = (string) $connection->getDatabaseName();
            fwrite($handle, "-- ========================================================\n");
            fwrite($handle, "-- Backup Database MBG DataReader Posyandu Desa Alastengah\n");
            fwrite($handle, "-- Waktu   : {$wibNow->format('Y-m-d H:i:s')} WIB\n");
            fwrite($handle, "-- Driver  : {$driver}\n");
            fwrite($handle, "-- Database: {$dbName}\n");
            fwrite($handle, "-- ========================================================\n\n");

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->dumpMysql($handle, $pdo);
            } elseif ($driver === 'sqlite') {
                $this->dumpSqlite($handle, $pdo);
            } else {
                throw new RuntimeException("Driver database '{$driver}' belum didukung untuk backup SQL.");
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function dumpMysql($handle, \PDO $pdo): void
    {
        fwrite($handle, "SET NAMES utf8mb4;\n");
        fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
        fwrite($handle, "SET TIME_ZONE = '+07:00';\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $tables = $tablesStmt ? $tablesStmt->fetchAll(\PDO::FETCH_NUM) : [];

        foreach ($tables as $row) {
            $table = (string) $row[0];
            $escapedTable = str_replace('`', '``', $table);

            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- Struktur tabel `{$escapedTable}`\n");
            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$escapedTable}`;\n");

            $createStmt = $pdo->query("SHOW CREATE TABLE `{$escapedTable}`");
            $createRow = $createStmt ? $createStmt->fetch(\PDO::FETCH_NUM) : null;
            if (! $createRow || ! isset($createRow[1])) {
                continue;
            }
            fwrite($handle, $createRow[1] . ";\n\n");

            $this->dumpTableRows($handle, $pdo, $table, '`');
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
    }

    /**
     * @param  resource  $handle
     */
    private function dumpSqlite($handle, \PDO $pdo): void
    {
        fwrite($handle, "PRAGMA foreign_keys = OFF;\n\n");

        $tablesStmt = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        $tables = $tablesStmt ? $tablesStmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        foreach ($tables as $tableInfo) {
            $table = (string) $tableInfo['name'];
            $createSql = (string) $tableInfo['sql'];
            $escapedTable = str_replace('"', '""', $table);

            fwrite($handle, "DROP TABLE IF EXISTS \"{$escapedTable}\";\n");
            fwrite($handle, $createSql . ";\n\n");

            $this->dumpTableRows($handle, $pdo, $table, '"');
        }

        fwrite($handle, "PRAGMA foreign_keys = ON;\n");
    }

    /**
     * @param  resource  $handle
     */
    private function dumpTableRows($handle, \PDO $pdo, string $table, string $quoteChar): void
    {
        $escapedTable = str_replace($quoteChar, $quoteChar . $quoteChar, $table);
        $stmt = $pdo->query("SELECT * FROM {$quoteChar}{$escapedTable}{$quoteChar}");
        if (! $stmt) {
            return;
        }

        $columns = null;
        $batch = [];
        $batchSize = 100;

        while (($row = $stmt->fetch(\PDO::FETCH_ASSOC)) !== false) {
            if ($columns === null) {
                $columns = array_map(
                    static fn (string $col) => $quoteChar . str_replace($quoteChar, $quoteChar . $quoteChar, $col) . $quoteChar,
                    array_keys($row)
                );
            }

            $values = [];
            foreach ($row as $val) {
                if ($val === null) {
                    $values[] = 'NULL';
                } elseif (is_int($val) || is_float($val)) {
                    $values[] = (string) $val;
                } else {
                    $values[] = $pdo->quote((string) $val);
                }
            }

            $batch[] = '(' . implode(', ', $values) . ')';

            if (count($batch) >= $batchSize) {
                fwrite(
                    $handle,
                    "INSERT INTO {$quoteChar}{$escapedTable}{$quoteChar} (" . implode(', ', $columns) . ") VALUES\n"
                    . implode(",\n", $batch) . ";\n"
                );
                $batch = [];
            }
        }

        if ($columns !== null && $batch !== []) {
            fwrite(
                $handle,
                "INSERT INTO {$quoteChar}{$escapedTable}{$quoteChar} (" . implode(', ', $columns) . ") VALUES\n"
                . implode(",\n", $batch) . ";\n\n"
            );
        } elseif ($columns !== null) {
            fwrite($handle, "\n");
        }
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes / 1048576, 2) . ' MB';
    }
}
