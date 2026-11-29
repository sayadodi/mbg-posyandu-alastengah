@include('errors.layout', [
    'code' => 419,
    'shortCodeLabel' => 'Sesi Kedaluwarsa',
    'tone' => 'ochre',
    'title' => 'Sesi Formulir Telah Berakhir',
    'description' => 'Halaman ini dibiarkan terbuka cukup lama sehingga kunci keamanan sesi otomatis diperbarui. Tenang — akun dan data yang sudah tersimpan tetap aman.',
    'steps' => [
        'Klik tombol "Muat Ulang Halaman" di bawah untuk memperbarui sesi keamanan.',
        'Jika Anda diminta masuk ulang, silakan login kembali seperti biasa lalu kirim ulang formulir.',
    ],
    'showReload' => true,
    'iconSvg' => '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
])
