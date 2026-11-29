<?php

namespace App\Services;

class MaintenanceModeService
{
    public const DEFAULT_MESSAGE = 'Aplikasi Posyandu Desa Alastengah sedang menjalani pembaruan singkat agar layanan makin stabil. Layanan akan segera normal kembali.';

    public function filePath(): string
    {
        return storage_path('app/private/maintenance-mode.json');
    }

    /**
     * @return array{enabled: bool, message: string, eta: ?string, enabled_at: ?string, enabled_by: ?string}
     */
    public function getState(): array
    {
        $defaults = [
            'enabled' => false,
            'message' => self::DEFAULT_MESSAGE,
            'eta' => null,
            'enabled_at' => null,
            'enabled_by' => null,
        ];

        $path = $this->filePath();
        if (! is_file($path)) {
            return $defaults;
        }

        $decoded = json_decode((string) @file_get_contents($path), true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $message = trim((string) ($decoded['message'] ?? ''));
        $eta = trim((string) ($decoded['eta'] ?? ''));

        return [
            'enabled' => (bool) ($decoded['enabled'] ?? false),
            'message' => $message !== '' ? $message : self::DEFAULT_MESSAGE,
            'eta' => $eta !== '' ? $eta : null,
            'enabled_at' => ! empty($decoded['enabled_at']) ? (string) $decoded['enabled_at'] : null,
            'enabled_by' => ! empty($decoded['enabled_by']) ? (string) $decoded['enabled_by'] : null,
        ];
    }

    public function isEnabled(): bool
    {
        return $this->getState()['enabled'];
    }

    /**
     * @return array{enabled: bool, message: string, eta: ?string, enabled_at: ?string, enabled_by: ?string}
     */
    public function enable(?string $message = null, ?string $eta = null, string $by = 'Developer'): array
    {
        $cleanMessage = mb_substr(trim((string) $message), 0, 320);
        $cleanEta = mb_substr(trim((string) $eta), 0, 80);

        $state = [
            'enabled' => true,
            'message' => $cleanMessage !== '' ? $cleanMessage : self::DEFAULT_MESSAGE,
            'eta' => $cleanEta !== '' ? $cleanEta : null,
            'enabled_at' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            'enabled_by' => mb_substr(trim($by) !== '' ? trim($by) : 'Developer', 0, 80),
        ];

        $this->writeState($state);

        return $state;
    }

    /**
     * @return array{enabled: bool, message: string, eta: ?string, enabled_at: ?string, enabled_by: ?string}
     */
    public function disable(): array
    {
        $current = $this->getState();
        $state = [
            'enabled' => false,
            'message' => $current['message'],
            'eta' => null,
            'enabled_at' => null,
            'enabled_by' => null,
        ];

        $this->writeState($state);

        return $state;
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeState(array $state): void
    {
        $path = $this->filePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            $path,
            json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }
}
