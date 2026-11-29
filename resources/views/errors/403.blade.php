@include('errors.layout', [
    'code' => 403,
    'shortCodeLabel' => 'Akses Dibatasi',
    'tone' => 'ochre',
    'title' => 'Anda Tidak Memiliki Akses ke Halaman Ini',
    'description' => 'Menu atau tindakan yang Anda buka hanya tersedia untuk akun dengan wewenang tertentu (misalnya Super Admin atau petugas dusun yang bersangkutan).',
    'steps' => [
        'Pastikan Anda masuk menggunakan akun petugas yang sesuai dengan wilayah dusun Anda.',
        'Untuk menu Pengaturan, Master Dusun, atau Kolom Dinamis, silakan hubungi Super Admin Posyandu.',
        'Klik tombol di bawah untuk kembali ke halaman kerja Anda.',
    ],
    'showReload' => false,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
])
