@include('errors.layout', [
    'code' => 404,
    'shortCodeLabel' => 'Tidak Ditemukan',
    'tone' => 'forest',
    'title' => 'Halaman Tidak Ditemukan',
    'description' => 'Alamat yang Anda buka tidak tersedia di sistem Posyandu Desa Alastengah — mungkin tautannya salah ketik, sudah dipindahkan, atau data tersebut telah dihapus.',
    'steps' => [
        'Periksa kembali alamat tautan yang Anda buka.',
        'Jika Anda sedang mencari data penerima MBG, buka langsung lewat menu kategori di samping atau halaman Beranda.',
        'Klik tombol di bawah untuk kembali ke halaman utama.',
    ],
    'showReload' => false,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M8.5 11h5"/></svg>',
])
