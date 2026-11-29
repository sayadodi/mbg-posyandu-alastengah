@php
    $statusCode = isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 500;
@endphp
@include('errors.layout', [
    'code' => $statusCode,
    'shortCodeLabel' => 'Gangguan Server',
    'tone' => 'terracotta',
    'title' => 'Server Sedang Mengalami Gangguan Sementara',
    'description' => 'Maaf, server membutuhkan waktu lebih lama atau sedang sibuk saat melayani permintaan Anda. Data yang sudah tersimpan tetap aman.',
    'steps' => [
        'Tunggu beberapa detik lalu klik "Muat Ulang Halaman".',
        'Jika gangguan berlanjut lebih dari beberapa menit, klik "Salin Info" lalu informasikan ke Admin Posyandu.',
    ],
    'showReload' => true,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
])
