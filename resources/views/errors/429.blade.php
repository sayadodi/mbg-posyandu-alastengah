@include('errors.layout', [
    'code' => 429,
    'shortCodeLabel' => 'Terlalu Cepat',
    'tone' => 'ochre',
    'title' => 'Terlalu Banyak Permintaan Sekaligus',
    'description' => 'Sistem mendeteksi terlalu banyak pengecekan atau klik berulang dalam waktu singkat. Pembatasan singkat ini menjaga aplikasi tetap cepat dan aman untuk semua warga & kader.',
    'steps' => [
        'Tunggu sekitar 1 menit tanpa menekan tombol berulang kali.',
        'Setelah itu klik "Muat Ulang Halaman" untuk melanjutkan kembali.',
    ],
    'showReload' => true,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v4"/><path d="m16.2 7.8 2.9-2.9"/><path d="M18 12h4"/><path d="m16.2 16.2 2.9 2.9"/><path d="M12 18v4"/><path d="m4.9 19.1 2.9-2.9"/><path d="M2 12h4"/><path d="m4.9 4.9 2.9 2.9"/></svg>',
])
