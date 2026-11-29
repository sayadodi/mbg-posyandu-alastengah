@php
    $statusCode = isset($exception) && method_exists($exception, 'getStatusCode') ? (int) $exception->getStatusCode() : 400;
@endphp
@include('errors.layout', [
    'code' => $statusCode,
    'shortCodeLabel' => 'Permintaan Tidak Valid',
    'tone' => 'ochre',
    'title' => 'Permintaan Tidak Dapat Diproses',
    'description' => 'Halaman atau data yang dikirim tidak sesuai dengan format yang diharapkan aplikasi.',
    'steps' => [
        'Kembali ke halaman sebelumnya lalu periksa ulang isian formulir Anda.',
        'Jika kendala berulang, klik "Salin Info" di bawah lalu kirimkan ke Admin Posyandu.',
    ],
    'showReload' => false,
])
