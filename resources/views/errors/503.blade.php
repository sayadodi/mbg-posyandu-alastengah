@php
    $maint = is_array($maintenanceState ?? null) ? $maintenanceState : null;
    $customDesc = ! empty($maint['message'])
        ? $maint['message']
        : 'Aplikasi Posyandu Desa Alastengah sedang diperbarui atau sedang sibuk sementara. Layanan akan segera normal kembali.';
    $stepsList = [];
    if (! empty($maint['eta'])) {
        $stepsList[] = 'Perkiraan pemeliharaan selesai: ' . $maint['eta'] . '.';
    }
    $stepsList[] = 'Mohon tunggu beberapa menit lalu klik tombol "Muat Ulang Halaman".';
    $stepsList[] = 'Seluruh data Posyandu yang sudah tersimpan sebelumnya tetap aman dan tidak berubah.';
@endphp
@include('errors.layout', [
    'code' => 503,
    'shortCodeLabel' => 'Pemeliharaan',
    'tone' => 'ochre',
    'title' => 'Sistem Sedang Pemeliharaan Singkat',
    'description' => $customDesc,
    'steps' => $stepsList,
    'showReload' => true,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
])
