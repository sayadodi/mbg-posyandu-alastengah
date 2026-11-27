@extends('portal.layout')

@section('title', 'Panduan Layanan · Posyandu Desa Alastengah')

@section('content')
    <section class="portal-hero">
        <div class="portal-container">
            <div class="section-header" style="margin-bottom: 32px;">
                <div>
                    <div class="eyebrow">
                        <span class="eyebrow-dot" aria-hidden="true"></span>
                        PANDUAN LAYANAN WARGA
                    </div>
                    <h1 class="hero-heading" style="margin-bottom: 8px;">
                        Cara memeriksa status <em>kepesertaan MBG</em>
                    </h1>
                    <p class="section-sub">
                        Ikuti tiga langkah singkat berikut untuk memverifikasi status keluarga Anda di Posyandu Desa Alastengah.
                    </p>
                </div>
                <a href="{{ route('portal.index') }}" class="portal-btn-outline">
                    &larr; Kembali ke Beranda
                </a>
            </div>

            {{-- 3 Langkah Bernomor Besar Serif --}}
            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-num">01</div>
                    <h2 class="step-title">Siapkan KK / KTP / KIA</h2>
                    <p class="step-desc">
                        Catat 16 digit Nomor Induk Kependudukan (NIK) ibu atau anak sesuai yang tertera pada Kartu Keluarga, KTP, atau Kartu Identitas Anak.
                    </p>
                </div>
                <div class="step-card">
                    <div class="step-num">02</div>
                    <h2 class="step-title">Masukkan 16 Digit NIK</h2>
                    <p class="step-desc">
                        Buka halaman Beranda, ketik tepat 16 digit angka NIK tanpa spasi, lalu tekan tombol <strong>Periksa Status</strong>.
                    </p>
                </div>
                <div class="step-card">
                    <div class="step-num">03</div>
                    <h2 class="step-title">Cek Status &amp; Jadwal Posyandu</h2>
                    <p class="step-desc">
                        Lihat status keaktifan, kategori sasaran, dan wilayah Posyandu. Bila diperlukan, simpan bukti status atau hubungi kader dusun setempat.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ Ringkas Berformat Accordion --}}
    <section class="portal-section">
        <div class="portal-container">
            <div class="section-header">
                <div>
                    <div class="section-kicker">Pertanyaan Umum</div>
                    <h2 class="section-heading">Tanya Jawab Seputar Layanan MBG</h2>
                </div>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>
                        <span>Bagaimana jika NIK saya belum terdaftar di portal?</span>
                        <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="faq-answer">
                        Pastikan kembali 16 digit NIK yang dimasukkan sudah tepat sesuai Kartu Keluarga atau KIA. Jika sudah benar namun tetap belum muncul, silakan datang ke jadwal Posyandu terdekat atau hubungi kader dusun di Desa Alastengah dengan membawa fotokopi KK/KIA untuk pendataan.
                    </div>
                </details>

                <details class="faq-item">
                    <summary>
                        <span>Apakah data pribadi dan NIK saya aman di portal ini?</span>
                        <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="faq-answer">
                        Ya. Portal tidak menyediakan daftar nama terbuka. Pencarian hanya melayani 16 digit NIK persis, dan hasilnya disamarkan langsung dari server (misalnya nama <strong>S*** R*****</strong> dan NIK <strong>3513••••••••0004</strong>). Tanggal lahir, alamat, HPHT, LILA, serta data keluarga lainnya tidak pernah dikirim ke halaman publik.
                    </div>
                </details>

                <details class="faq-item">
                    <summary>
                        <span>Apa arti status "Proses Verifikasi"?</span>
                        <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="faq-answer">
                        Artinya identitas Anda sudah tercatat di sistem Posyandu Desa Alastengah, namun masih ada kelengkapan atau penyesuaian data yang sedang diperiksa oleh kader Posyandu. Anda dapat mengonfirmasikan data KK/KIA saat kunjungan Posyandu berikutnya.
                    </div>
                </details>

                <details class="faq-item">
                    <summary>
                        <span>Siapa saja yang termasuk sasaran program MBG Posyandu?</span>
                        <svg class="faq-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="faq-answer">
                        Kelompok sasaran meliputi: <strong>Ibu Hamil</strong>, <strong>Ibu Menyusui</strong> (beserta anak pendamping hingga usia 24 bulan), serta <strong>Batita &amp; Balita</strong> usia 6 hingga 59 bulan (di bawah 5 tahun) yang berdomisili dan tercatat di Posyandu Desa Alastengah.
                    </div>
                </details>
            </div>
        </div>
    </section>
@endsection
