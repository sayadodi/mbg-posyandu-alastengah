<?php

namespace Tests\Feature;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\KolomDinamis;
use App\Models\MasterIbu;
use App\Models\Penerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MbgFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@posyandu.id')->firstOrFail();

        // Fixture sintetis khusus pengujian (tidak lagi memakai seeder contoh di database/seeders)
        $krajan = Dusun::create([
            'nama' => 'Krajan',
            'keterangan' => 'Dusun Krajan (Fixture Test)',
        ]);

        User::create([
            'name' => 'Petugas Dusun Krajan',
            'email' => 'krajan@posyandu.id',
            'password' => \Illuminate\Support\Facades\Hash::make('mbg2026'),
            'role' => 'petugas_dusun',
            'dusun_id' => $krajan->id,
        ]);

        $katMap = KategoriPenerima::pluck('id', 'kode');

        $bumilSamples = [
            ['1995-03-11', '0001', 'IBU HAMIL TEST SATU'],
            ['1997-07-20', '0002', 'IBU HAMIL TEST DUA'],
        ];
        foreach ($bumilSamples as [$dob, $suffix, $nama]) {
            $seg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($dob), 'P');
            $nik = "351312{$seg}{$suffix}";
            Penerima::create([
                'dusun_id' => $krajan->id,
                'kategori_id' => $katMap['bumil'],
                'nik' => $nik,
                'nama' => $nama,
                'tanggal_lahir' => $dob,
                'jenis_kelamin' => 'P',
                'hpht' => now()->subMonths(4)->format('Y-m-d'),
                'lila' => '25.5',
            ]);
            MasterIbu::syncFromData($krajan->id, $nik, $nama, $dob);
        }

        $busuiSamples = [
            ['1994-05-12', '0011', 'IBU MENYUSUI TEST SATU'],
            ['1996-09-18', '0012', 'IBU MENYUSUI TEST DUA'],
        ];
        foreach ($busuiSamples as [$dob, $suffix, $nama]) {
            $seg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($dob), 'P');
            $nik = "351312{$seg}{$suffix}";
            Penerima::create([
                'dusun_id' => $krajan->id,
                'kategori_id' => $katMap['busui'],
                'nik' => $nik,
                'nama' => $nama,
                'tanggal_lahir' => $dob,
                'jenis_kelamin' => 'P',
                'lila' => '26.0',
            ]);
            MasterIbu::syncFromData($krajan->id, $nik, $nama, $dob);
        }

        $batitaDob = now()->subMonths(18)->format('Y-m-d');
        $batitaSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($batitaDob), 'L');
        Penerima::create([
            'dusun_id' => $krajan->id,
            'kategori_id' => $katMap['batita'],
            'nik' => "351312{$batitaSeg}0021",
            'nama' => 'BATITA TEST SATU',
            'tanggal_lahir' => $batitaDob,
            'jenis_kelamin' => 'L',
            'lila' => '15.0',
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $balitaDob = now()->subMonths(26 + $i)->format('Y-m-d');
            $jk = $i % 2 === 0 ? 'P' : 'L';
            $balitaSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($balitaDob), $jk);
            Penerima::create([
                'dusun_id' => $krajan->id,
                'kategori_id' => $katMap['balita'],
                'nik' => "351312{$balitaSeg}003{$i}",
                'nama' => "BALITA TEST {$i}",
                'tanggal_lahir' => $balitaDob,
                'jenis_kelamin' => $jk,
                'lila' => '15.5',
            ]);
        }
    }

    public function test_fixtures_cover_all_four_categories_and_super_admin(): void
    {
        $this->assertEquals(9, Penerima::count());
        $this->assertEquals(2, Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'bumil'))->count());
        $this->assertEquals(2, Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'busui'))->count());
        $this->assertEquals(1, Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'batita'))->count());
        $this->assertEquals(4, Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'balita'))->count());
        $this->assertTrue($this->admin->isSuperAdmin());
    }

    public function test_dashboard_requires_auth_and_renders_stats(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $response = $this->actingAs($this->admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Krajan');
    }

    public function test_crud_penerima_and_dynamic_columns(): void
    {
        $dusun = Dusun::where('nama', 'Krajan')->firstOrFail();
        $balita = KategoriPenerima::where('kode', 'balita')->firstOrFail();
        $catatanKolom = KolomDinamis::create([
            'kategori_id' => $balita->id,
            'nama_kolom' => 'Catatan Kader',
            'tipe_data' => 'text',
            'wajib' => false,
            'urutan' => 1,
        ]);

        // Create
        $this->actingAs($this->admin)
            ->post('/penerima/balita', [
                'dusun_id' => $dusun->id,
                'nik' => '3513121005230001',
                'nama' => 'Budi Santoso Test',
                'tanggal_lahir' => '2023-05-10',
                'jenis_kelamin' => 'L',
                'lila' => '16.5',
                'kolom' => [
                    $catatanKolom->id => 'Sehat',
                ],
            ])
            ->assertRedirect('/penerima/balita');

        $penerima = Penerima::where('nik', '3513121005230001')->firstOrFail();
        $this->assertEquals('Budi Santoso Test', $penerima->nama);
        $this->assertEquals('16.5', $penerima->lila);
        $this->assertEquals('Sehat', $penerima->nilaiUntukKolom($catatanKolom->id));

        // Update
        $this->actingAs($this->admin)
            ->put("/penerima/balita/{$penerima->id}", [
                'dusun_id' => $dusun->id,
                'nik' => '3513121005230001',
                'nama' => 'Budi Santoso Updated',
                'tanggal_lahir' => '2023-05-10',
                'jenis_kelamin' => 'L',
                'lila' => '17.0',
                'kolom' => [
                    $catatanKolom->id => 'Aktif',
                ],
            ])
            ->assertRedirect('/penerima/balita');

        $penerima->refresh();
        $this->assertEquals('Budi Santoso Updated', $penerima->nama);
        $this->assertEquals('17.0', $penerima->lila);
        $this->assertEquals('Aktif', $penerima->nilaiUntukKolom($catatanKolom->id));

        // Delete
        $this->actingAs($this->admin)
            ->delete("/penerima/balita/{$penerima->id}")
            ->assertRedirect('/penerima/balita');

        $this->assertDatabaseMissing('penerima', ['id' => $penerima->id]);
    }

    public function test_bumil_rejects_male_gender(): void
    {
        $dusun = Dusun::where('nama', 'Krajan')->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/penerima/bumil', [
                'dusun_id' => $dusun->id,
                'nik' => '3513129999990002',
                'nama' => 'Invalid Bumil',
                'tanggal_lahir' => '1995-01-01',
                'jenis_kelamin' => 'L',
                'hpht' => '2026-01-01',
                'lila' => '25',
            ])
            ->assertSessionHasErrors('jenis_kelamin');
    }

    public function test_dusun_crud_and_delete_protection(): void
    {
        $krajan = Dusun::where('nama', 'Krajan')->firstOrFail();

        // Cannot delete Krajan because it has penerima
        $this->actingAs($this->admin)
            ->delete("/dusun/{$krajan->id}")
            ->assertRedirect('/dusun')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('dusun', ['id' => $krajan->id]);

        // Create & delete empty dusun
        $this->actingAs($this->admin)
            ->post('/dusun', [
                'nama' => 'Karangsari',
                'keterangan' => 'Dusun baru',
            ])
            ->assertRedirect('/dusun');

        $baru = Dusun::where('nama', 'Karangsari')->firstOrFail();

        $this->actingAs($this->admin)
            ->delete("/dusun/{$baru->id}")
            ->assertRedirect('/dusun')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('dusun', ['id' => $baru->id]);
    }

    public function test_kolom_dinamis_crud(): void
    {
        $balita = KategoriPenerima::where('kode', 'balita')->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/kolom', [
                'kategori_id' => $balita->id,
                'nama_kolom' => 'Berat Badan',
                'tipe_data' => 'number',
                'wajib' => '1',
                'urutan' => 2,
            ])
            ->assertRedirect('/kolom');

        $kolom = KolomDinamis::where('nama_kolom', 'Berat Badan')->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/kolom/{$kolom->id}", [
                'kategori_id' => $balita->id,
                'nama_kolom' => 'Berat Badan (kg)',
                'tipe_data' => 'number',
                'wajib' => '0',
                'urutan' => 3,
            ])
            ->assertRedirect('/kolom');

        $this->assertDatabaseHas('kolom_dinamis', ['id' => $kolom->id, 'nama_kolom' => 'Berat Badan (kg)']);

        $this->actingAs($this->admin)
            ->delete("/kolom/{$kolom->id}")
            ->assertRedirect('/kolom');

        $this->assertDatabaseMissing('kolom_dinamis', ['id' => $kolom->id]);
    }

    public function test_export_excel_and_pdf_return_success(): void
    {
        $dusun = Dusun::firstOrFail();

        // Semua export laporan wajib memilih satu dusun (tidak boleh semua dusun)
        $this->actingAs($this->admin)->get('/export/excel')->assertRedirect('/export')->assertSessionHas('error');
        $this->actingAs($this->admin)->get('/export/excel?format=laporan')->assertRedirect('/export')->assertSessionHas('error');
        $this->actingAs($this->admin)->get('/export/pdf')->assertRedirect('/export')->assertSessionHas('error');

        $tanggalIndo = now()->locale('id')->translatedFormat('d F Y');
        $expectedBaseName = "Laporan Penerima MBG Posyandu Desa Alastengah - Dusun {$dusun->nama} - {$tanggalIndo}";

        $excelResponse = $this->actingAs($this->admin)->get('/export/excel?dusun_id=' . $dusun->id);
        $excelResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('content-type')
        );
        $excelDisposition = (string) $excelResponse->headers->get('content-disposition');
        $this->assertStringContainsString("{$expectedBaseName}.xlsx", $excelDisposition);
        $this->assertStringNotContainsString('template', strtolower($excelDisposition));

        $laporanResponse = $this->actingAs($this->admin)->get('/export/excel?format=laporan&dusun_id=' . $dusun->id);
        $laporanResponse->assertStatus(200);
        $laporanDisposition = (string) $laporanResponse->headers->get('content-disposition');
        $this->assertStringContainsString("{$expectedBaseName}.xlsx", $laporanDisposition);
        $this->assertStringNotContainsString('template', strtolower($laporanDisposition));

        $pdfResponse = $this->actingAs($this->admin)->get('/export/pdf?dusun_id=' . $dusun->id);
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString(
            'application/pdf',
            (string) $pdfResponse->headers->get('content-type')
        );
        $pdfDisposition = (string) $pdfResponse->headers->get('content-disposition');
        $this->assertStringContainsString("{$expectedBaseName}.pdf", $pdfDisposition);
        $this->assertStringNotContainsString('template', strtolower($pdfDisposition));

        // Pastikan HTML template PDF mengikuti struktur kolom template Excel utama (template-04)
        $pdfHtml = view('export.pdf', [
            'sections' => [
                [
                    'kategori' => KategoriPenerima::where('kode', 'busui')->firstOrFail(),
                    'subKategoriLabel' => 'POS - Ibu Menyusui',
                    'rows' => collect([[
                        'nama_lengkap' => 'CONTOH IBU MENYUSUI',
                        'tanggal_lahir' => '10/05/1995',
                        'gender' => 'P',
                        'identity_code' => '9999015005950001',
                        'kategori' => 'POS',
                        'sub_kategori' => 'POS - Ibu Menyusui',
                        'hpht' => '-',
                        'nama_anak' => 'CONTOH ANAK',
                        'nik_anak' => '9999011001260002',
                        'tanggal_lahir_anak' => '10/01/2026',
                        'nama_ibu' => '-',
                        'nik_ibu' => '-',
                    ]]),
                ],
                [
                    'kategori' => KategoriPenerima::where('kode', 'balita')->firstOrFail(),
                    'subKategoriLabel' => 'POS - Balita',
                    'rows' => collect([[
                        'nama_lengkap' => 'CONTOH BALITA',
                        'tanggal_lahir' => '15/06/2023',
                        'gender' => 'L',
                        'identity_code' => '9999011506230003',
                        'kategori' => 'POS',
                        'sub_kategori' => 'POS - Balita',
                        'hpht' => '-',
                        'nama_anak' => '-',
                        'nik_anak' => '-',
                        'tanggal_lahir_anak' => '-',
                        'nama_ibu' => 'CONTOH IBU BALITA',
                        'nik_ibu' => '9999015505930004',
                    ]]),
                ],
            ],
            'dusunNama' => $dusun->nama,
            'grandTotal' => 2,
            'tanggalCetak' => now()->locale('id')->translatedFormat('d F Y, H:i'),
        ])->render();
        $this->assertStringContainsString('POS - Ibu Menyusui', $pdfHtml);
        $this->assertStringContainsString('Nama Anak', $pdfHtml);
        $this->assertStringContainsString('NIK Anak', $pdfHtml);
        $this->assertStringContainsString('Tgl Lahir Anak', $pdfHtml);
        $this->assertStringContainsString('POS - Balita', $pdfHtml);
        $this->assertStringContainsString('Nama Ibu', $pdfHtml);
        $this->assertStringContainsString('NIK Ibu', $pdfHtml);
        $this->assertStringNotContainsString('tanggal_lahir_ibu', $pdfHtml);
    }

    public function test_petugas_dusun_access_is_scoped_and_restricted(): void
    {
        $krajan = Dusun::where('nama', 'Krajan')->firstOrFail();
        $dusunLain = Dusun::create(['nama' => 'Karangsari', 'keterangan' => 'Dusun lain']);
        $balita = KategoriPenerima::where('kode', 'balita')->firstOrFail();

        // Data di dusun lain
        $penerimaLain = Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $balita->id,
            'nik' => '3513128888880001',
            'nama' => 'Anak Dusun Karangsari',
            'tanggal_lahir' => '2023-02-01',
            'jenis_kelamin' => 'L',
        ]);

        $petugasKrajan = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        // Petugas Krajan hanya melihat data Krajan, tidak melihat data Karangsari
        $this->actingAs($petugasKrajan)
            ->get('/penerima/balita')
            ->assertStatus(200)
            ->assertDontSee('Anak Dusun Karangsari');

        // Petugas bisa menambah data (dusun_id dipaksa ke dusun miliknya meski dimanipulasi)
        $this->actingAs($petugasKrajan)
            ->post('/penerima/balita', [
                'dusun_id' => $dusunLain->id,
                'nik' => '3513125003230002',
                'nama' => 'Anak Baru Krajan',
                'tanggal_lahir' => '2023-03-10',
                'jenis_kelamin' => 'P',
                'lila' => '15',
            ])
            ->assertRedirect('/penerima/balita');

        $this->assertDatabaseHas('penerima', [
            'nik' => '3513125003230002',
            'dusun_id' => $krajan->id,
        ]);

        // Petugas boleh edit data di dusun miliknya (dusun_id tetap terkunci ke dusun miliknya)
        $milikKrajan = Penerima::where('nik', '3513125003230002')->firstOrFail();
        $this->actingAs($petugasKrajan)
            ->put("/penerima/balita/{$milikKrajan->id}", [
                'dusun_id' => $dusunLain->id,
                'nik' => '3513125003230002',
                'nama' => 'Anak Krajan Diedit Petugas',
                'tanggal_lahir' => '2023-03-10',
                'jenis_kelamin' => 'P',
                'lila' => '15.5',
            ])
            ->assertRedirect('/penerima/balita');

        $milikKrajan->refresh();
        $this->assertSame('Anak Krajan Diedit Petugas', $milikKrajan->nama);
        $this->assertSame($krajan->id, $milikKrajan->dusun_id);

        // Petugas BOLEH hapus data di dusun miliknya sendiri
        $this->actingAs($petugasKrajan)
            ->delete("/penerima/balita/{$milikKrajan->id}")
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penerima', ['id' => $milikKrajan->id]);

        // Petugas BOLEH download template & import Excel untuk dusunnya sendiri,
        // namun dusun_id dipaksa ke dusunnya dan NIK milik dusun lain tidak boleh ditimpa
        $this->actingAs($petugasKrajan)->get('/penerima/balita/template')->assertStatus(200);

        $petugasSheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $petugasSheet->getActiveSheet();
        $sheet->setTitle('Balita');
        $sheet->fromArray(['No', 'NISN/NIK', 'Nama Penerima', 'Tanggal Lahir', 'Jenis Kelamin ID', 'Kolom Ilegal'], null, 'A1');
        $sheet->fromArray([1, '3513121506230099', 'Anak Import Petugas', '2023-06-15', 'L', 'X'], null, 'A2');
        $sheet->fromArray([2, $penerimaLain->nik, 'Coba Timpa Dusun Lain', '2023-02-01', 'L', 'Y'], null, 'A3');

        $tmpImport = tempnam(sys_get_temp_dir(), 'mbg_ptg_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($petugasSheet))->save($tmpImport);

        $petugasUpload = new \Illuminate\Http\UploadedFile(
            $tmpImport,
            'petugas.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($petugasKrajan)
            ->post('/penerima/balita/import', [
                'dusun_id' => $dusunLain->id,
                'skip_missing_kolom' => '1',
                'auto_create_kolom' => '1',
                'file' => $petugasUpload,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        @unlink($tmpImport);

        $this->assertDatabaseHas('penerima', [
            'nik' => '3513121506230099',
            'dusun_id' => $krajan->id,
        ]);
        // Data dusun lain tidak tertimpa/berpindah dusun dan kolom dinamis global tidak ikut dibuat
        $penerimaLain->refresh();
        $this->assertSame($dusunLain->id, $penerimaLain->dusun_id);
        $this->assertSame('Anak Dusun Karangsari', $penerimaLain->nama);
        $this->assertDatabaseMissing('kolom_dinamis', ['nama_kolom' => 'Kolom Ilegal']);

        // Petugas tidak boleh edit/hapus data dusun lain, kelola dusun, kolom dinamis, atau pengaturan/ubah password
        $this->actingAs($petugasKrajan)
            ->put("/penerima/balita/{$penerimaLain->id}", [
                'dusun_id' => $krajan->id,
                'nik' => '3513128888880001',
                'nama' => 'Coba Ubah',
                'tanggal_lahir' => '2023-02-01',
                'jenis_kelamin' => 'L',
            ])
            ->assertStatus(403);

        $this->actingAs($petugasKrajan)->delete("/penerima/balita/{$penerimaLain->id}")->assertStatus(403);
        $this->actingAs($petugasKrajan)->get('/dusun')->assertStatus(403);
        $this->actingAs($petugasKrajan)->post('/dusun', ['nama' => 'Dusun Ilegal'])->assertStatus(403);
        $this->actingAs($petugasKrajan)->get('/kolom')->assertStatus(403);
        $this->actingAs($petugasKrajan)->get('/pengaturan')->assertStatus(403);
        $this->actingAs($petugasKrajan)->put('/pengaturan/password', [])->assertStatus(403);

        // Petugas hanya boleh export laporan dusunnya sendiri (dusun_id dusun lain diabaikan)
        $this->actingAs($petugasKrajan)->get('/export')->assertStatus(200);
        $petugasExcel = $this->actingAs($petugasKrajan)->get('/export/excel?dusun_id=' . $dusunLain->id);
        $petugasExcel->assertStatus(200);
        $this->assertStringContainsString('krajan', strtolower((string) $petugasExcel->headers->get('content-disposition')));
        $this->actingAs($petugasKrajan)->get('/export/pdf?dusun_id=' . $dusunLain->id)->assertStatus(200);
    }

    public function test_super_admin_can_create_petugas_dusun_account(): void
    {
        $dusun = Dusun::create(['nama' => 'Sidoarjo', 'keterangan' => 'Dusun baru']);

        $this->actingAs($this->admin)
            ->post('/pengaturan/users', [
                'name' => 'Petugas Sidoarjo',
                'email' => 'sidoarjo@posyandu.id',
                'password' => 'rahasia123',
                'role' => 'petugas_dusun',
                'dusun_id' => $dusun->id,
            ])
            ->assertRedirect('/pengaturan');

        $this->assertDatabaseHas('users', [
            'email' => 'sidoarjo@posyandu.id',
            'role' => 'petugas_dusun',
            'dusun_id' => $dusun->id,
        ]);

        $petugas = User::where('email', 'sidoarjo@posyandu.id')->firstOrFail();

        // Super admin dapat reset password petugas posyandu
        $this->actingAs($this->admin)
            ->put("/pengaturan/users/{$petugas->id}/password", [
                'password' => 'passwordbaru99',
                'password_confirmation' => 'passwordbaru99',
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('success');

        $petugas->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('passwordbaru99', $petugas->password));
    }

    public function test_super_admin_can_bulk_delete_selected_and_all_penerima(): void
    {
        $balitaKategori = KategoriPenerima::where('kode', 'balita')->firstOrFail();
        $dusunLain = Dusun::create(['nama' => 'Dusun Sebelah', 'keterangan' => 'Uji isolasi bulk delete']);
        $balitaDusunLain = Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $balitaKategori->id,
            'nik' => '3513121404230077',
            'nama' => 'Balita Dusun Sebelah',
            'tanggal_lahir' => '2023-04-14',
            'jenis_kelamin' => 'L',
        ]);

        $balitaIds = Penerima::where('kategori_id', $balitaKategori->id)
            ->where('dusun_id', Dusun::where('nama', 'Krajan')->value('id'))
            ->orderBy('id')
            ->pluck('id');

        $this->assertGreaterThan(3, $balitaIds->count());

        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        // Petugas tidak dapat menghapus data dusun lain meski ID dusun lain ikut dikirim
        $this->actingAs($petugas)
            ->delete('/penerima/balita', [
                'mode' => 'selected',
                'ids' => [$balitaDusunLain->id],
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('penerima', ['id' => $balitaDusunLain->id]);

        // Petugas BOLEH hapus massal terpilih pada dusunnya sendiri, data dusun lain tetap aman
        $this->actingAs($petugas)
            ->delete('/penerima/balita', [
                'mode' => 'selected',
                'ids' => [$balitaIds[0], $balitaDusunLain->id],
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penerima', ['id' => $balitaIds[0]]);
        $this->assertDatabaseHas('penerima', ['id' => $balitaDusunLain->id]);

        // Super Admin hapus terpilih
        $selectedIds = [$balitaIds[1], $balitaIds[2]];
        $this->actingAs($this->admin)
            ->delete('/penerima/balita', [
                'mode' => 'selected',
                'ids' => $selectedIds,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        foreach ($selectedIds as $deletedId) {
            $this->assertDatabaseMissing('penerima', ['id' => $deletedId]);
        }
        $this->assertDatabaseHas('penerima', ['id' => $balitaIds[3]]);

        // Petugas hapus semua hanya menghapus dusun miliknya meski dusun_id lain dikirim
        $this->actingAs($petugas)
            ->delete('/penerima/balita', [
                'mode' => 'all',
                'dusun_id' => $dusunLain->id,
                'confirm_text' => 'HAPUS',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('penerima', ['id' => $balitaIds[3]]);
        $this->assertDatabaseHas('penerima', ['id' => $balitaDusunLain->id]);

        // Tanpa verifikasi HAPUS, hapus semua oleh Super Admin ditolak
        $this->actingAs($this->admin)
            ->delete('/penerima/balita', [
                'mode' => 'all',
                'confirm_text' => 'SALAH',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('error');

        $this->assertGreaterThan(0, Penerima::where('kategori_id', $balitaKategori->id)->count());

        $this->actingAs($this->admin)
            ->delete('/penerima/balita', [
                'mode' => 'all',
                'confirm_text' => 'HAPUS',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        $remainingBalita = Penerima::where('kategori_id', $balitaKategori->id)->count();
        $this->assertSame(0, $remainingBalita);
        // Kategori lain tetap aman
        $this->assertGreaterThan(0, Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'bumil'))->count());

        // Template Excel bisa diunduh oleh Petugas Dusun dan Super Admin
        $this->actingAs($petugas)->get('/penerima/balita/template')->assertStatus(200);
        $this->actingAs($this->admin)
            ->get('/penerima/balita/template')
            ->assertStatus(200);
    }

    public function test_super_admin_multisheet_import_and_dynamic_column_detection(): void
    {
        $dusun = Dusun::firstOrFail();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $bumilSheet = $spreadsheet->getActiveSheet();
        $bumilSheet->setTitle('Bumil');
        $bumilSheet->fromArray(['LAPORAN BUMIL'], null, 'A1');
        $bumilSheet->fromArray(['No', 'NISN/NIK', 'Nama Penerima', 'Tanggal Lahir', 'Jenis Kelamin ID', 'Berat Badan'], null, 'A2');
        $bumilSheet->fromArray([1, '3513120000000011', 'Ibu Test Import', '1995-04-10', 'P', '58.5'], null, 'A3');

        $balitaSheet = $spreadsheet->createSheet();
        $balitaSheet->setTitle('Balita');
        $balitaSheet->fromArray(['No', 'NISN/NIK', 'Nama Penerima', 'Tanggal Lahir', 'Jenis Kelamin ID', 'Tinggi Badan'], null, 'A1');
        $balitaSheet->fromArray([1, '3513120000000012', 'Anak Test Import', '2023-06-12', 'L', '85'], null, 'A2');

        $tempPath = tempnam(sys_get_temp_dir(), 'mbg_test_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempPath,
            'multi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // Klik Import pertama: mendeteksi kolom baru dan menampilkan konfirmasi pending_import
        $this->actingAs($this->admin)
            ->post('/penerima/balita/import', [
                'dusun_id' => $dusun->id,
                'import_all_sheets' => '1',
                'file' => $uploadedFile,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('pending_import');

        $pending = session('pending_import');
        $this->assertNotEmpty($pending['token']);
        $this->assertContains('Berat Badan (Ibu Hamil)', $pending['missing_columns']);
        $this->assertContains('Tinggi Badan (Balita)', $pending['missing_columns']);
        $this->assertDatabaseMissing('kolom_dinamis', ['nama_kolom' => 'Berat Badan']);

        // Langkah 2: Pilih "Tambahkan Otomatis & Import" menggunakan token pending
        $this->actingAs($this->admin)
            ->post('/penerima/balita/import', [
                'pending_import_token' => $pending['token'],
                'dusun_id' => $dusun->id,
                'import_all_sheets' => '1',
                'auto_create_kolom' => '1',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('info');

        $this->assertDatabaseHas('penerima', ['nik' => '3513120000000011', 'nama' => 'Ibu Test Import']);
        $this->assertDatabaseHas('penerima', ['nik' => '3513120000000012', 'nama' => 'Anak Test Import']);
        $this->assertDatabaseHas('kolom_dinamis', ['nama_kolom' => 'Berat Badan', 'tipe_data' => 'number']);
        $this->assertDatabaseHas('kolom_dinamis', ['nama_kolom' => 'Tinggi Badan', 'tipe_data' => 'number']);
        $this->assertDatabaseHas('nilai_kolom_dinamis', ['nilai' => '58.5']);
        $this->assertDatabaseHas('nilai_kolom_dinamis', ['nilai' => '85']);

        @unlink($tempPath);
    }

    public function test_forward_only_category_move(): void
    {
        $bumil = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'bumil'))->firstOrFail();
        $batita = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'batita'))->firstOrFail();
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();
        $dusunLain = Dusun::create(['nama' => 'Sukun Test', 'keterangan' => 'Dusun lain']);
        $bumilKategori = KategoriPenerima::where('kode', 'bumil')->firstOrFail();
        $bumilDusunLain = Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $bumilKategori->id,
            'nik' => '3513125005950009',
            'nama' => 'Bumil Dusun Lain',
            'tanggal_lahir' => '1995-05-10',
            'jenis_kelamin' => 'P',
        ]);

        // Petugas dusun tidak boleh memindahkan data milik dusun lain
        $this->actingAs($petugas)
            ->patch("/penerima/bumil/{$bumilDusunLain->id}/pindah", ['target_kode' => 'busui'])
            ->assertStatus(403);

        // Petugas dusun BOLEH memindahkan data milik dusunnya sendiri (Bumil -> Busui)
        $this->actingAs($petugas)
            ->patch("/penerima/bumil/{$bumil->id}/pindah", ['target_kode' => 'busui'])
            ->assertRedirect('/penerima/bumil')
            ->assertSessionHas('success');

        $bumil->refresh();
        $this->assertSame('busui', $bumil->kategori->kode);

        // Busui -> Bumil (sebaliknya) ditolak
        $this->actingAs($this->admin)
            ->patch("/penerima/busui/{$bumil->id}/pindah", ['target_kode' => 'bumil'])
            ->assertStatus(422);

        // Busui (dengan anak pendamping + LILA anak) -> Lanjut ke Batita
        $childDob = now()->subMonths(12)->format('Y-m-d');
        $childSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($childDob), 'L');
        $childNik = "351312{$childSeg}0099";
        $ibuNama = $bumil->nama;
        $ibuNik = $bumil->nik;

        $bumil->update([
            'nama_anak' => 'ANAK LANJUT BATITA',
            'nik_anak' => $childNik,
            'tanggal_lahir_anak' => $childDob,
            'lila_anak' => '14.5',
        ]);

        $this->actingAs($this->admin)
            ->patch("/penerima/busui/{$bumil->id}/pindah", [
                'target_kode' => 'batita',
                'jenis_kelamin_anak' => 'L',
            ])
            ->assertRedirect('/penerima/busui')
            ->assertSessionHas('success');

        $bumil->refresh();
        $this->assertSame('batita', $bumil->kategori->kode);
        $this->assertSame($childNik, $bumil->nik);
        $this->assertSame('ANAK LANJUT BATITA', $bumil->nama);
        $this->assertSame('14.5', $bumil->lila);
        $this->assertSame(mb_strtoupper($ibuNama), $bumil->nama_ibu);
        $this->assertSame($ibuNik, $bumil->nik_ibu);

        // Batita -> Balita berhasil
        $this->actingAs($this->admin)
            ->patch("/penerima/batita/{$batita->id}/pindah", ['target_kode' => 'balita'])
            ->assertRedirect('/penerima/batita')
            ->assertSessionHas('success');

        $batita->refresh();
        $this->assertSame('balita', $batita->kategori->kode);

        // Balita -> Batita (sebaliknya) ditolak
        $this->actingAs($this->admin)
            ->patch("/penerima/balita/{$batita->id}/pindah", ['target_kode' => 'batita'])
            ->assertStatus(422);

        // Busui dengan anak >= 3 tahun BOLEH langsung pindah 1-klik ke Balita
        $busuiKategori = KategoriPenerima::where('kode', 'busui')->firstOrFail();
        $anak3ThnDob = now()->subMonths(40)->format('Y-m-d');
        $anak3ThnSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($anak3ThnDob), 'P');
        $anak3ThnNik = "351312{$anak3ThnSeg}0088";
        $busuiDirect = Penerima::create([
            'dusun_id' => $bumil->dusun_id,
            'kategori_id' => $busuiKategori->id,
            'nik' => '3513125505940077',
            'nama' => 'IBU LANGSUNG BALITA',
            'tanggal_lahir' => '1994-05-15',
            'jenis_kelamin' => 'P',
            'nama_anak' => 'ANAK LANGSUNG BALITA',
            'nik_anak' => $anak3ThnNik,
            'tanggal_lahir_anak' => $anak3ThnDob,
        ]);

        $this->actingAs($petugas)
            ->patch("/penerima/busui/{$busuiDirect->id}/pindah", [
                'target_kode' => 'balita',
                'jenis_kelamin_anak' => 'P',
            ])
            ->assertRedirect('/penerima/busui')
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $busuiDirect->refresh();
        $this->assertSame('balita', $busuiDirect->kategori->kode);
        $this->assertSame($anak3ThnNik, $busuiDirect->nik);
        $this->assertSame('ANAK LANGSUNG BALITA', $busuiDirect->nama);
        $this->assertSame('IBU LANGSUNG BALITA', $busuiDirect->nama_ibu);
    }

    public function test_template04_export_and_import_with_companion_fields(): void
    {
        $dusun = Dusun::firstOrFail();

        // Uji export kedua format: template-04 (utama, wajib per dusun, langsung dari template asli) dan laporan (format ke-2)
        $t04Response = $this->actingAs($this->admin)->get('/export/excel?dusun_id=' . $dusun->id);
        $t04Response->assertStatus(200);
        $exportedPath = $t04Response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($exportedPath);

        $exportedBook = \PhpOffice\PhpSpreadsheet\IOFactory::load($exportedPath);
        $this->assertNotNull($exportedBook->getSheetByName('template'));
        $this->assertNotNull($exportedBook->getSheetByName('subcategory'));
        $exportedSheet = $exportedBook->getSheetByName('template');
        $this->assertSame('template-04', $exportedSheet->getCell('Z1')->getValue());
        $this->assertNotEmpty((string) $exportedSheet->getCell('A3')->getValue());
        $this->assertSame('POS', (string) $exportedSheet->getCell('G3')->getValue());
        $this->assertSame('nik', (string) $exportedSheet->getCell('E3')->getValue());
        $exportedBook->disconnectWorksheets();

        $this->actingAs($this->admin)->get('/export/excel?format=laporan&dusun_id=' . $dusun->id)->assertStatus(200);

        // Uji import workbook format template-04 (memakai data dummy sintetis sepenuhnya)
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('template');
        $sheet->fromArray([
            'nama_lengkap', 'tanggal_lahir', 'gender', 'nik', 'type', 'identity_code',
            'kategori', 'sub_kategori', 'date_of_birth', 'subcategory', 'fullname', 'hpht',
            'nama_anak', 'type_identity_anak', 'identity_code_anak', 'tanggal_lahir_anak',
            'nama_ibu', 'type_identity_ibu', 'identity_code_ibu',
        ], null, 'A1');
        $sheet->setCellValue('Z1', 'template-04');
        $sheet->fromArray(['Tuliskan nama penerima...'], null, 'A2');

        // Row 3: Bumil dummy
        $sheet->fromArray([
            'CONTOH IBU HAMIL', '11/03/1998', 'P', null, 'nik', '9999015103980001',
            'POS', 'POS - Ibu Hamil', "'11/03/1998", 'pos15-ibu-hamil', 'CONTOH IBU HAMIL', '02/06/2026',
            null, null, null, null, null, null, null,
        ], null, 'A3');

        // Row 4: Busui dengan anak pendamping dummy
        $sheet->fromArray([
            'CONTOH IBU MENYUSUI', '01/07/1994', 'P', null, 'nik', '9999014107940002',
            'POS', 'POS - Ibu Menyusui', "'01/07/1994", 'pos15-ibu-menyusui', 'CONTOH IBU MENYUSUI', null,
            'CONTOH ANAK PENDAMPING', 'nik', '9999015001260003', '10/01/2026', null, null, null,
        ], null, 'A4');

        // Row 5: Balita dengan data ibu dummy
        $sheet->fromArray([
            'CONTOH BALITA SATU', '24/04/2022', 'P', null, 'nik', '9999016404220004',
            'POS', 'POS - Balita', "'24/04/2022", 'pos15-balita', 'CONTOH BALITA SATU', null,
            null, null, null, null, 'CONTOH IBU BALITA', 'nik', '9999016207960005',
        ], null, 'A5');

        $tempPath = tempnam(sys_get_temp_dir(), 'mbg_t04_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempPath,
            'template04.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($this->admin)
            ->post('/penerima/balita/import', [
                'dusun_id' => $dusun->id,
                'file' => $uploadedFile,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        $bumil = Penerima::where('nik', '9999015103980001')->firstOrFail();
        $this->assertSame('CONTOH IBU HAMIL', $bumil->nama);
        $this->assertSame('2026-06-02', $bumil->hpht?->format('Y-m-d'));

        $busui = Penerima::where('nik', '9999014107940002')->firstOrFail();
        $this->assertSame('CONTOH IBU MENYUSUI', $busui->nama);
        $this->assertSame('CONTOH ANAK PENDAMPING', $busui->nama_anak);
        $this->assertSame('9999015001260003', $busui->nik_anak);
        $this->assertSame('2026-01-10', $busui->tanggal_lahir_anak?->format('Y-m-d'));

        $balita = Penerima::where('nik', '9999016404220004')->firstOrFail();
        $this->assertSame('CONTOH BALITA SATU', $balita->nama);
        $this->assertSame('CONTOH IBU BALITA', $balita->nama_ibu);
        $this->assertSame('9999016207960005', $balita->nik_ibu);

        @unlink($tempPath);
    }

    public function test_official_nik_dob_and_age_guideline_validations(): void
    {
        $dusun = Dusun::firstOrFail();

        // 1. Digit 7-12 NIK tidak sesuai tanggal lahir & gender -> TETAP tersimpan dengan peringatan (warning) untuk Super Admin & Petugas Dusun
        $this->actingAs($this->admin)
            ->post('/penerima/balita', [
                'dusun_id' => $dusun->id,
                'nik' => '3513129901230001',
                'nama' => 'Test Salah NIK',
                'tanggal_lahir' => '2023-05-10',
                'jenis_kelamin' => 'L',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $savedMismatch = Penerima::where('nik', '3513129901230001')->firstOrFail();
        $this->assertFalse($savedMismatch->isNikConsistentWithDob());

        // Petugas Dusun mengubah NIK ke NIK yang tidak sesuai DOB -> tetap bisa disimpan dengan peringatan
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();
        $this->actingAs($petugas)
            ->put("/penerima/balita/{$savedMismatch->id}", [
                'dusun_id' => $dusun->id,
                'nik' => '3513128801230001',
                'nama' => 'Test Salah NIK Edit',
                'tanggal_lahir' => '2023-05-10',
                'jenis_kelamin' => 'L',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');
        $this->assertDatabaseHas('penerima', ['id' => $savedMismatch->id, 'nik' => '3513128801230001']);

        // 2. Balita usia >= 60 bulan (> 59 bulan, telat entry) -> TETAP tersimpan dengan peringatan merah
        $oldBalitaDob = now()->subMonths(62)->format('Y-m-d');
        $oldBalitaSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($oldBalitaDob), 'L');
        $this->actingAs($this->admin)
            ->post('/penerima/balita', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$oldBalitaSeg}0001",
                'nama' => 'Balita Lewat Batas',
                'tanggal_lahir' => $oldBalitaDob,
                'jenis_kelamin' => 'L',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $savedOldBalita = Penerima::where('nik', "351312{$oldBalitaSeg}0001")->firstOrFail();
        $this->assertSame('danger', $savedOldBalita->validationSeverity('balita'));

        // 3. Batita usia >= 36 bulan (seharusnya di Balita) -> TETAP tersimpan dengan peringatan pindah ke Balita (kuning)
        $batitaReadyBalitaDob = now()->subMonths(40)->format('Y-m-d');
        $batitaReadyBalitaSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($batitaReadyBalitaDob), 'L');
        $ibuBatitaDob = '1994-03-10';
        $ibuBatitaSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($ibuBatitaDob), 'P');
        $this->actingAs($this->admin)
            ->post('/penerima/batita', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$batitaReadyBalitaSeg}0002",
                'nama' => 'Batita Siap Balita',
                'tanggal_lahir' => $batitaReadyBalitaDob,
                'jenis_kelamin' => 'L',
                'nama_ibu' => 'Ibu Batita',
                'nik_ibu' => "351312{$ibuBatitaSeg}0002",
                'tanggal_lahir_ibu' => $ibuBatitaDob,
            ])
            ->assertRedirect('/penerima/batita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $savedBatita = Penerima::where('nik', "351312{$batitaReadyBalitaSeg}0002")->firstOrFail();
        $this->assertSame('warning', $savedBatita->validationSeverity('batita'));

        // 4. Busui dengan anak pendamping usia > 24 bulan (telat entry) -> TETAP tersimpan dengan peringatan pindah ke Batita (merah)
        $busuiDob = '1995-05-10';
        $busuiSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($busuiDob), 'P');
        $this->actingAs($this->admin)
            ->post('/penerima/busui', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$busuiSeg}0003",
                'nama' => 'Busui Anak Tua',
                'tanggal_lahir' => $busuiDob,
                'jenis_kelamin' => 'P',
                'nama_anak' => 'Anak Terlalu Besar',
                'nik_anak' => '3513121001200001',
                'tanggal_lahir_anak' => now()->subMonths(30)->format('Y-m-d'),
            ])
            ->assertRedirect('/penerima/busui')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $savedOldBusui = Penerima::where('nik', "351312{$busuiSeg}0003")->firstOrFail();
        $this->assertSame('danger', $savedOldBusui->validationSeverity('busui'));

        // 4b. Busui dengan tanggal lahir anak <= tanggal lahir ibu (tertukar) -> tetap ditolak
        $this->actingAs($this->admin)
            ->post('/penerima/busui', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$busuiSeg}0004",
                'nama' => 'Busui Tanggal Tertukar',
                'tanggal_lahir' => '2025-05-10',
                'jenis_kelamin' => 'P',
                'nama_anak' => 'Anak Tertukar',
                'nik_anak' => '3513121001200002',
                'tanggal_lahir_anak' => '2024-11-05',
            ])
            ->assertSessionHasErrors('tanggal_lahir_anak');

        // 4c. Bumil dengan HPHT > 11 bulan -> TETAP tersimpan dengan peringatan pindah ke Ibu Menyusui
        $bumilDob = '1996-08-12';
        $bumilSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($bumilDob), 'P');
        $this->actingAs($this->admin)
            ->post('/penerima/bumil', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$bumilSeg}0005",
                'nama' => 'Bumil Hpht Lama',
                'tanggal_lahir' => $bumilDob,
                'jenis_kelamin' => 'P',
                'hpht' => now()->subMonths(13)->format('Y-m-d'),
            ])
            ->assertRedirect('/penerima/bumil')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $savedOldBumil = Penerima::where('nik', "351312{$bumilSeg}0005")->firstOrFail();
        $this->assertSame('danger', $savedOldBumil->validationSeverity('bumil'));

        // 4d. Dashboard menampilkan panel Perlu Tindak Lanjut & halaman Export menampilkan ringkasan status Merah
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Perlu Tindak Lanjut')
            ->assertSee('Ibu Hamil — HPHT')
            ->assertSee('Ibu Menyusui — Anak')
            ->assertSee('Batita — Usia')
            ->assertSee('Balita — Usia');

        $this->actingAs($this->admin)
            ->get('/export?dusun_id=' . $dusun->id)
            ->assertStatus(200)
            ->assertSee('berstatus Merah');

        // 5. Filter status validasi (bermasalah / merah vs valid) berjalan
        $this->actingAs($this->admin)
            ->get('/penerima/balita?status_validasi=bermasalah')
            ->assertStatus(200);
        $this->actingAs($this->admin)
            ->get('/penerima/balita?status_validasi=valid')
            ->assertStatus(200);

        // 6. Optimistic locking mencegah timpa data jika 2 petugas edit bersamaan
        $target = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'balita'))->firstOrFail();
        $staleTimestamp = $target->updated_at->copy()->subMinutes(5)->toIso8601String();
        $originalName = $target->nama;

        $this->actingAs($this->admin)
            ->put("/penerima/balita/{$target->id}", [
                'dusun_id' => $target->dusun_id,
                'nik' => $target->nik,
                'nama' => 'Nama Tertimpa',
                'tanggal_lahir' => $target->tanggal_lahir->format('Y-m-d'),
                'jenis_kelamin' => $target->jenis_kelamin,
                'expected_updated_at' => $staleTimestamp,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('warning');

        $target->refresh();
        $this->assertSame($originalName, $target->nama);
    }

    public function test_master_ibu_persists_after_child_deleted_and_validates_tanggal_lahir_ibu(): void
    {
        $dusun = Dusun::firstOrFail();

        // Fixture Bumil & Busui otomatis tersinkron ke master_ibu
        $this->assertGreaterThanOrEqual(4, MasterIbu::count());

        $childDob = now()->subMonths(30)->format('Y-m-d');
        $childSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($childDob), 'L');
        $childNik = "351312{$childSeg}0111";

        $ibuDob = '1994-07-15';
        $ibuSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($ibuDob), 'P');
        $ibuNik = "351312{$ibuSeg}0222";

        // 1. Jika NIK Ibu tidak cocok dengan Tanggal Lahir Ibu -> tetap tersimpan dengan peringatan (warning) & ditandai merah
        $this->actingAs($this->admin)
            ->post('/penerima/balita', [
                'dusun_id' => $dusun->id,
                'nik' => "351312{$childSeg}0110",
                'nama' => 'Balita Salah NIK Ibu',
                'tanggal_lahir' => $childDob,
                'jenis_kelamin' => 'L',
                'nama_ibu' => 'Ibu Mismatch',
                'nik_ibu' => '3513129901940222',
                'tanggal_lahir_ibu' => $ibuDob,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $mismatchChild = Penerima::where('nik', "351312{$childSeg}0110")->firstOrFail();
        $this->assertNotEmpty($mismatchChild->guidelineWarnings('balita'));

        // 2. Simpan Balita dengan Data Ibu lengkap (termasuk tanggal_lahir_ibu internal) -> tersinkron ke master_ibu
        $this->actingAs($this->admin)
            ->post('/penerima/balita', [
                'dusun_id' => $dusun->id,
                'nik' => $childNik,
                'nama' => 'Balita Lulus Nanti',
                'tanggal_lahir' => $childDob,
                'jenis_kelamin' => 'L',
                'nama_ibu' => 'Ibu Rahmawati',
                'nik_ibu' => $ibuNik,
                'tanggal_lahir_ibu' => $ibuDob,
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        $balita = Penerima::where('nik', $childNik)->firstOrFail();
        $this->assertSame($ibuDob, $balita->tanggal_lahir_ibu?->format('Y-m-d'));

        $masterIbu = MasterIbu::where('nik', $ibuNik)->firstOrFail();
        $this->assertSame('IBU RAHMAWATI', $masterIbu->nama);
        $this->assertSame($ibuDob, $masterIbu->tanggal_lahir?->format('Y-m-d'));

        // 3. Export template-04 tetap mempertahankan struktur kolom resmi (tanggal_lahir_ibu TIDAK diekspor)
        $exportResponse = $this->actingAs($this->admin)->get('/export/excel?dusun_id=' . $dusun->id);
        $exportResponse->assertStatus(200);
        $exportedPath = $exportResponse->baseResponse->getFile()->getPathname();
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($exportedPath);
        $sheet = $book->getSheetByName('template');
        $headers = $sheet->rangeToArray('A1:T1', null, true, false)[0];
        $this->assertNotContains('tanggal_lahir_ibu', $headers);
        $this->assertSame('identity_code_ibu', $headers[18]);
        $book->disconnectWorksheets();

        // 4. Hapus anak (misal sudah > 59 bulan / lulus Balita) -> data anak terhapus, namun master_ibu tetap utuh
        $this->actingAs($this->admin)
            ->delete("/penerima/balita/{$balita->id}")
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('penerima', ['nik' => $childNik]);
        $this->assertDatabaseHas('master_ibu', ['nik' => $ibuNik, 'nama' => 'IBU RAHMAWATI']);

        // 5. Siklus berulang: Ibu hamil lagi -> daftarkan kembali ke Bumil menggunakan data dari Master Ibu
        $this->actingAs($this->admin)
            ->post('/penerima/bumil', [
                'dusun_id' => $dusun->id,
                'nik' => $masterIbu->nik,
                'nama' => $masterIbu->nama,
                'tanggal_lahir' => $masterIbu->tanggal_lahir->format('Y-m-d'),
                'jenis_kelamin' => 'P',
                'hpht' => now()->subMonths(3)->format('Y-m-d'),
            ])
            ->assertRedirect('/penerima/bumil')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('penerima', ['nik' => $ibuNik, 'nama' => 'IBU RAHMAWATI']);
    }

    public function test_master_ibu_page_crud_sync_and_petugas_scoping(): void
    {
        $dusun = Dusun::firstOrFail();
        $dusunLain = Dusun::create(['nama' => 'Dusun Sebelah', 'keterangan' => 'Test']);
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        // 1. Halaman Master Ibu bisa dibuka Super Admin & Petugas Dusun
        $this->actingAs($this->admin)->get('/master-ibu')->assertStatus(200)->assertSee('Master Data Ibu');
        $this->actingAs($petugas)->get('/master-ibu')->assertStatus(200)->assertSee('Master Data Ibu');

        // 2. Sinkronkan dari Penerima mengisi ulang master_ibu jika kosong
        MasterIbu::query()->delete();
        $this->assertSame(0, MasterIbu::count());

        $this->actingAs($this->admin)
            ->post('/master-ibu/sync')
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertGreaterThanOrEqual(4, MasterIbu::count());

        // 3. Tambah & Edit Master Ibu
        $dob = '1993-08-20';
        $seg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($dob), 'P');
        $nik = "351312{$seg}0555";

        $this->actingAs($this->admin)
            ->post('/master-ibu', [
                'dusun_id' => $dusunLain->id,
                'nik' => $nik,
                'nama' => 'Siti Aminah',
                'tanggal_lahir' => $dob,
            ])
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');

        $ibuLain = MasterIbu::where('nik', $nik)->firstOrFail();
        $this->assertSame('SITI AMINAH', $ibuLain->nama);

        // 3b. Jika ada anak Balita yang terhubung ke Master Ibu, nama anak ditampilkan di halaman Master Ibu
        $balitaKategori = KategoriPenerima::where('kode', 'balita')->firstOrFail();
        $anakDob = now()->subMonths(24)->format('Y-m-d');
        $anakSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($anakDob), 'L');
        Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $balitaKategori->id,
            'nik' => "351312{$anakSeg}0556",
            'nama' => 'BIMA PRATAMA',
            'tanggal_lahir' => $anakDob,
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'SITI AMINAH',
            'nik_ibu' => $nik,
        ]);

        $this->actingAs($this->admin)
            ->get('/master-ibu?q=' . $nik)
            ->assertStatus(200)
            ->assertSee('BIMA PRATAMA')
            ->assertSee('Ibu dari 1 anak');

        // 4. Petugas Dusun tidak boleh edit atau hapus Master Ibu milik dusun lain,
        // tetapi BOLEH hapus Master Ibu arsip milik dusunnya sendiri
        $this->actingAs($petugas)
            ->put("/master-ibu/{$ibuLain->id}", [
                'dusun_id' => $dusun->id,
                'nik' => $nik,
                'nama' => 'Diubah Paksa',
                'tanggal_lahir' => $dob,
            ])
            ->assertStatus(403);

        $this->actingAs($petugas)
            ->delete("/master-ibu/{$ibuLain->id}")
            ->assertStatus(403);

        $ibuKrajanArsip = MasterIbu::create([
            'dusun_id' => $dusun->id,
            'nik' => '3513125203940088',
            'nama' => 'IBU ARSIP KRAJAN',
            'tanggal_lahir' => '1994-03-12',
        ]);
        $this->actingAs($petugas)
            ->delete("/master-ibu/{$ibuKrajanArsip->id}")
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('master_ibu', ['id' => $ibuKrajanArsip->id]);

        // 5. Super Admin bisa edit Master Ibu
        $this->actingAs($this->admin)
            ->put("/master-ibu/{$ibuLain->id}", [
                'dusun_id' => $dusunLain->id,
                'nik' => $nik,
                'nama' => 'Siti Aminah Baru',
                'tanggal_lahir' => $dob,
            ])
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertDatabaseHas('master_ibu', ['id' => $ibuLain->id, 'nama' => 'SITI AMINAH BARU']);

        // 5b. Proteksi hapus: Master Ibu dengan NIK valid yang masih terhubung ke anak Balita TIDAK boleh dihapus
        $this->actingAs($this->admin)
            ->delete("/master-ibu/{$ibuLain->id}")
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('master_ibu', ['id' => $ibuLain->id]);

        // 5c. Pengecualian proteksi: Master Ibu dengan NIK salah/tidak sesuai tgl lahir BOLEH dihapus meski masih terhubung
        $wrongNikIbu = MasterIbu::create([
            'dusun_id' => $dusunLain->id,
            'nik' => '3513129901930777',
            'nama' => 'IBU SALAH NIK',
            'tanggal_lahir' => $dob,
        ]);
        Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $balitaKategori->id,
            'nik' => "351312{$anakSeg}0557",
            'nama' => 'ANAK SALAH NIK IBU',
            'tanggal_lahir' => $anakDob,
            'jenis_kelamin' => 'L',
            'nama_ibu' => 'IBU SALAH NIK',
            'nik_ibu' => '3513129901930777',
        ]);

        $this->actingAs($this->admin)
            ->delete("/master-ibu/{$wrongNikIbu->id}")
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('master_ibu', ['id' => $wrongNikIbu->id]);

        // 5d. Setelah anak terhubung dilepas/dihapus, Master Ibu valid boleh dihapus
        Penerima::where('nik_ibu', $nik)->delete();
        $this->actingAs($this->admin)
            ->delete("/master-ibu/{$ibuLain->id}")
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('master_ibu', ['id' => $ibuLain->id]);
    }

    public function test_master_ibu_search_active_status_exact_nik_and_spaced_query(): void
    {
        $dusunLain = Dusun::create(['nama' => 'Dusun Timur Uji']);
        $petugasKrajan = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        // Ambil fixture Busui yang aktif di Dusun Krajan
        $busui = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'busui'))->firstOrFail();
        $spacedNik = trim(chunk_split($busui->nik, 4, ' '));

        // 1. Search context=main menampilkan status [Aktif: Ibu Menyusui], id string, dan cocok dengan NIK berspasi
        $resMain = $this->actingAs($this->admin)->getJson('/master-ibu/search?context=main&q=' . urlencode($spacedNik));
        $resMain->assertStatus(200);
        $first = $resMain->json('results.0');
        $this->assertNotNull($first);
        $this->assertIsString($first['id']);
        $this->assertSame($busui->nik, $first['nik']);
        $this->assertSame('Ibu Menyusui', $first['active_kategori']);
        $this->assertStringContainsString('[Aktif: Ibu Menyusui]', $first['text']);

        // 2. Search tanpa context=main (untuk Batita/Balita) tidak memunculkan badge [Aktif:] di label teks
        $resComp = $this->actingAs($this->admin)->getJson('/master-ibu/search?q=' . urlencode($busui->nik));
        $resComp->assertStatus(200);
        $this->assertStringNotContainsString('[Aktif:', $resComp->json('results.0.text'));

        // 3. Exact NIK lookup (16 digit) mengembalikan exact Master Ibu + status aktif penerima
        $resExact = $this->actingAs($this->admin)->getJson('/master-ibu/search?exact_nik=1&context=main&q=' . $busui->nik);
        $resExact->assertStatus(200)
            ->assertJsonPath('exact.nik', $busui->nik)
            ->assertJsonPath('active_recipient.kategori', 'Ibu Menyusui')
            ->assertJsonPath('active_recipient.same_dusun', true);

        // 4. Privasi lintas dusun: Petugas Dusun Krajan mengecek NIK aktif milik dusun lain tidak membocorkan nama/dusun lain
        $bumilKat = KategoriPenerima::where('kode', 'bumil')->firstOrFail();
        $otherNik = '3513145506930099';
        Penerima::create([
            'dusun_id' => $dusunLain->id,
            'kategori_id' => $bumilKat->id,
            'nik' => $otherNik,
            'nama' => 'IBU DUSUN TIMUR',
            'tanggal_lahir' => '1993-06-15',
            'jenis_kelamin' => 'P',
        ]);
        MasterIbu::syncFromData($dusunLain->id, $otherNik, 'IBU DUSUN TIMUR', '1993-06-15');

        $resCross = $this->actingAs($petugasKrajan)->getJson('/master-ibu/search?exact_nik=1&context=main&q=' . $otherNik);
        $resCross->assertStatus(200)
            ->assertJsonPath('exact', null)
            ->assertJsonPath('active_recipient.kategori', 'Ibu Hamil')
            ->assertJsonPath('active_recipient.dusun', 'dusun lain')
            ->assertJsonPath('active_recipient.same_dusun', false);
    }

    public function test_public_portal_lookup_masks_sensitive_data_and_requires_exact_nik(): void
    {
        // 1. Guest langsung melihat portal resmi di root (/), /cakupan, /panduan tanpa login (serta redirect 301 tautan lama /cek & /portal)
        $this->get('/cek')->assertStatus(301)->assertRedirect('/');
        $this->get('/portal')->assertStatus(301)->assertRedirect('/');
        $this->get('/petugas/login')->assertRedirect('/login');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Layanan Informasi Program MBG')
            ->assertSee('Posyandu Desa Alastengah')
            ->assertSee('og-image.webp')
            ->assertSee('hero-posyandu.webp');

        $this->get('/cakupan')
            ->assertStatus(200)
            ->assertSee('Cakupan Data')
            ->assertSee('cat-ibu-hamil.webp')
            ->assertSee('Sebaran per Posyandu / Dusun');

        $this->get('/panduan')
            ->assertStatus(200)
            ->assertSee('Tanya Jawab Seputar Layanan MBG');

        // 2. NIK < 16 digit ditolak validasi pada /verifikasi-nik maupun /api/verifikasi-nik
        $this->post('/verifikasi-nik', ['nik' => '12345'])->assertSessionHasErrors('nik');
        $this->postJson('/api/verifikasi-nik', ['nik' => '12345'])->assertStatus(422);

        // 3. Cek NIK penerima AKTIF via JSON API /api/verifikasi-nik -> masking tepat 1 huruf awal + 8 titik tengah, ZERO data sensitif
        $dusun = Dusun::firstOrFail();
        $balitaKat = KategoriPenerima::where('kode', 'balita')->firstOrFail();
        $cleanDob = now()->subMonths(24)->format('Y-m-d');
        $cleanSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($cleanDob), 'P');
        $cleanNik = "351312{$cleanSeg}0004";

        $aktifPenerima = Penerima::create([
            'dusun_id' => $dusun->id,
            'kategori_id' => $balitaKat->id,
            'nik' => $cleanNik,
            'nama' => 'Siti Rahayu',
            'tanggal_lahir' => $cleanDob,
            'jenis_kelamin' => 'P',
            'lila' => '15.8',
            'nama_ibu' => 'RAHASIA NAMA IBU',
            'nik_ibu' => '3513125505900099',
        ]);

        $apiAktif = $this->postJson('/api/verifikasi-nik', ['nik' => $cleanNik]);
        $apiAktif->assertStatus(200)
            ->assertJson([
                'status' => 'AKTIF',
                'masked_name' => 'S*** R*****',
                'masked_nik' => '3513••••••••0004',
                'kategori' => 'Balita',
            ])
            ->assertJsonMissingPath('tanggal_lahir')
            ->assertJsonMissingPath('lila')
            ->assertJsonMissingPath('hpht')
            ->assertJsonMissingPath('nama_ibu')
            ->assertJsonMissingPath('nik_ibu');

        $this->assertStringNotContainsString($cleanNik, $apiAktif->getContent());
        $this->assertStringNotContainsString('Siti Rahayu', $apiAktif->getContent());
        $this->assertStringNotContainsString('RAHASIA NAMA IBU', $apiAktif->getContent());

        // 4. Cek NIK dengan data sedang perlu verifikasi (mismatch / danger flag) -> status VERIFIKASI
        $verifNik = '3513129901230088';
        Penerima::create([
            'dusun_id' => $dusun->id,
            'kategori_id' => $balitaKat->id,
            'nik' => $verifNik,
            'nama' => 'Budi Santoso',
            'tanggal_lahir' => $cleanDob,
            'jenis_kelamin' => 'L',
        ]);

        $this->postJson('/api/verifikasi-nik', ['nik' => $verifNik])
            ->assertStatus(200)
            ->assertJson([
                'status' => 'VERIFIKASI',
                'masked_name' => 'B*** S******',
                'masked_nik' => '3513••••••••0088',
            ]);

        // 5. Cek NIK anak pendamping pada Busui -> status AKTIF tanpa membocorkan nama ibu
        $busui = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'busui'))->firstOrFail();
        $busui->update([
            'nama_anak' => 'ZAHRA KHAIRUNNISA',
            'nik_anak' => '3513125002260077',
            'tanggal_lahir_anak' => '2026-02-10',
        ]);

        $apiPendamping = $this->postJson('/api/verifikasi-nik', ['nik' => '3513125002260077']);
        $apiPendamping->assertStatus(200)
            ->assertJson([
                'status' => 'AKTIF',
                'masked_name' => 'Z**** K**********',
                'masked_nik' => '3513••••••••0077',
            ]);
        $this->assertStringNotContainsString($busui->nama, $apiPendamping->getContent());

        // 6. Cek NIK yang tidak terdaftar -> status BELUM_TERDAFTAR (via JSON & fallback POST /verifikasi-nik)
        $this->postJson('/api/verifikasi-nik', ['nik' => '9999999999999999'])
            ->assertStatus(200)
            ->assertJson([
                'status' => 'BELUM_TERDAFTAR',
                'masked_nik' => '9999••••••••9999',
            ]);

        $this->followingRedirects()
            ->post('/verifikasi-nik', ['nik' => $cleanNik])
            ->assertStatus(200)
            ->assertSee('Terdaftar Aktif')
            ->assertSee('S*** R*****')
            ->assertSee('3513••••••••0004')
            ->assertDontSee($cleanNik)
            ->assertDontSee('Siti Rahayu')
            ->assertDontSee('RAHASIA NAMA IBU');
    }

    public function test_big_data_scale_bulk_sync_ajax_search_filtered_bulk_delete_and_stream_export(): void
    {
        $dusun = Dusun::firstOrFail();
        $dusunLain = Dusun::create(['nama' => 'Dusun Besar', 'keterangan' => 'Uji skala besar']);
        $balitaKat = KategoriPenerima::where('kode', 'balita')->firstOrFail();
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        $cleanDob = now()->subMonths(24)->format('Y-m-d');
        $cleanSeg = Penerima::expectedDobSegmentFrom(\Carbon\Carbon::parse($cleanDob), 'L');
        $now = now();

        // Sisipkan 600 data (melewati batas chunk 500): 550 hijau valid + 50 merah (NIK tidak cocok)
        $bulkRows = [];
        for ($i = 1; $i <= 600; $i++) {
            $isRed = $i > 550;
            $suffix = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $nik = $isRed ? "351399990123{$suffix}" : "351388{$cleanSeg}{$suffix}";
            $bulkRows[] = [
                'dusun_id' => $dusunLain->id,
                'kategori_id' => $balitaKat->id,
                'nik' => $nik,
                'nama' => "BALITA SKALA {$i}",
                'tanggal_lahir' => $cleanDob,
                'jenis_kelamin' => 'L',
                'nama_ibu' => "IBU SKALA {$i}",
                'nik_ibu' => "351377500592{$suffix}",
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        \Illuminate\Support\Facades\DB::table('penerima')->insert($bulkRows);
        \App\Http\Controllers\PortalController::clearPublicStatsCache();

        // 1. Dashboard GROUP BY aggregate & Portal cache berjalan akurat pada 600+ data
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200)->assertSee('Dusun Besar');
        $this->get('/cakupan')->assertStatus(200)->assertSee('Dusun Besar');

        // 2. Sinkronisasi massal Master Ibu dengan chunkById + bulkSync (600 ibu)
        $this->actingAs($this->admin)
            ->post('/master-ibu/sync')
            ->assertRedirect('/master-ibu')
            ->assertSessionHas('success');
        $this->assertGreaterThanOrEqual(600, MasterIbu::where('dusun_id', $dusunLain->id)->count());

        // 3. Select2 AJAX /master-ibu/search dibatasi maks 25 & taat scope Petugas Dusun
        $ajaxAll = $this->actingAs($this->admin)->getJson('/master-ibu/search?q=IBU SKALA');
        $ajaxAll->assertStatus(200);
        $this->assertCount(25, $ajaxAll->json('results'));

        $ajaxPetugas = $this->actingAs($petugas)->getJson('/master-ibu/search?q=IBU SKALA');
        $ajaxPetugas->assertStatus(200);
        $this->assertCount(0, $ajaxPetugas->json('results'));

        // 4. Filter status_validasi=merah & per_page=50 menggunakan lightweight cursor pagination
        $this->actingAs($this->admin)
            ->get("/penerima/balita?dusun_id={$dusunLain->id}&status_validasi=merah&per_page=50")
            ->assertStatus(200)
            ->assertSee('BALITA SKALA 600');

        // 5. Filtered bulk delete (status_validasi=merah) HANYA menghapus 50 data merah, 550 data hijau tetap aman!
        $this->actingAs($this->admin)
            ->delete('/penerima/balita', [
                'mode' => 'all',
                'confirm_text' => 'HAPUS',
                'dusun_id' => $dusunLain->id,
                'status_validasi' => 'merah',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('success');

        $this->assertSame(550, Penerima::where('dusun_id', $dusunLain->id)->count());

        // 6. Stream export template-04 untuk 550 baris berjalan mulus & valid
        $exportRes = $this->actingAs($this->admin)->get('/export/excel?dusun_id=' . $dusunLain->id);
        $exportRes->assertStatus(200);
        $exportedPath = $exportRes->baseResponse->getFile()->getPathname();
        $this->assertFileExists($exportedPath);
        $this->assertGreaterThan(10000, filesize($exportedPath));
    }

    public function test_security_hardening_headers_bruteforce_formula_injection_and_access_controls(): void
    {
        // 1. Security Headers lengkap & Cache-Control no-store pada halaman terautentikasi
        $publicRes = $this->get('/');
        $publicRes->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $publicRes->headers->get('Content-Security-Policy'));

        $adminRes = $this->actingAs($this->admin)->get('/dashboard');
        $adminRes->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $adminRes->headers->get('Cache-Control'));

        // 2. Proteksi Brute-Force Login (5x gagal -> terkunci otomatis)
        auth()->logout();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'admin@posyandu.id',
                'password' => 'salah-terus-123',
            ])->assertSessionHasErrors('email');
        }
        $lockedRes = $this->post('/login', [
            'email' => 'admin@posyandu.id',
            'password' => 'mbg2026',
        ]);
        $lockedRes->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));

        // 3. Pertahanan Excel Formula Injection (CWE-1236)
        $this->assertSame("'=HYPERLINK(\"http://evil.test\")", \App\Http\Controllers\ExportController::sanitizeSpreadsheetText('=HYPERLINK("http://evil.test")'));
        $this->assertSame("'+1+1", \App\Http\Controllers\ExportController::sanitizeSpreadsheetText('+1+1'));
        $this->assertSame("'-CMD", \App\Http\Controllers\ExportController::sanitizeSpreadsheetText('-CMD'));
        $this->assertSame("'@SUM(A1)", \App\Http\Controllers\ExportController::sanitizeSpreadsheetText('@SUM(A1)'));
        $this->assertSame('SITI AMINAH', \App\Http\Controllers\ExportController::sanitizeSpreadsheetText('SITI AMINAH'));

        // 4. Super Admin tidak bisa menurunkan peran dirinya sendiri & password lemah ditolak
        $this->actingAs($this->admin)
            ->put("/pengaturan/users/{$this->admin->id}", [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => 'petugas_dusun',
                'dusun_id' => Dusun::firstOrFail()->id,
            ])
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->isSuperAdmin());

        $this->actingAs($this->admin)
            ->post('/pengaturan/users', [
                'name' => 'Akun Lemah',
                'email' => 'lemah@posyandu.id',
                'password' => '123456',
                'role' => 'petugas_dusun',
                'dusun_id' => Dusun::firstOrFail()->id,
            ])
            ->assertSessionHasErrors('password');

        // 5. Honeypot anti-bot di Portal Publik menolak bot tanpa query DB
        $this->postJson('/api/verifikasi-nik', [
            'nik' => '3513125005950001',
            'website' => 'https://bot-spam.example',
        ])->assertStatus(422);

        // 6. Token pending import tidak dapat dipalsukan lintas sesi
        $this->actingAs($this->admin)
            ->post('/penerima/balita/import', [
                'pending_import_token' => str_repeat('a', 32),
                'dusun_id' => Dusun::firstOrFail()->id,
                'skip_missing_kolom' => '1',
            ])
            ->assertRedirect('/penerima/balita')
            ->assertSessionHas('error');
    }

    public function test_interactive_telegram_backup_bot_encrypted_zip_and_schedule(): void
    {
        $tmpDir = storage_path('app/private/test_backups_' . bin2hex(random_bytes(4)));
        $tmpSchedule = $tmpDir . DIRECTORY_SEPARATOR . 'schedule.json';
        $testZipPass = 'uji-sandi-zip-rahasia-2026';

        config([
            'backup.telegram_bot_token' => '123456:TEST_TOKEN',
            'backup.telegram_chat_id' => '999888777',
            'backup.telegram_webhook_secret' => 'webhook-secret-uji-123',
            'backup.zip_password' => $testZipPass,
            'backup.retention_days' => 30,
            'backup.storage_dir' => $tmpDir,
            'backup.schedule_file' => $tmpSchedule,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200),
        ]);

        try {
            // 1. Webhook menolak request tanpa / salah secret token
            $this->postJson('/api/telegram/backup-webhook', ['message' => ['chat' => ['id' => 999888777], 'text' => '/start']])
                ->assertStatus(403);

            // 2. Chat ID tidak berwenang ditolak secara sopan tanpa membuat backup
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'message' => ['chat' => ['id' => 111222333], 'text' => '/backup'],
                ])
                ->assertStatus(200)
                ->assertJson(['ok' => true]);

            \Illuminate\Support\Facades\Http::assertSent(function ($request) {
                return str_contains($request->url(), '/sendMessage')
                    && (string) ($request['chat_id'] ?? '') === '111222333'
                    && str_contains((string) ($request['text'] ?? ''), 'Akses ditolak');
            });

            // 3. Perintah /start dari admin menampilkan menu interaktif Bahasa Indonesia
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'message' => ['chat' => ['id' => 999888777], 'text' => '/start'],
                ])
                ->assertStatus(200);

            \Illuminate\Support\Facades\Http::assertSent(function ($request) {
                return str_contains($request->url(), '/sendMessage')
                    && (string) ($request['chat_id'] ?? '') === '999888777'
                    && str_contains((string) ($request['text'] ?? ''), 'Bot Backup Posyandu Desa Alastengah');
            });

            // 4. Atur jadwal otomatis via tombol inline (Mingguan -> Rabu) & /setjam 21:30
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'callback_query' => [
                        'id' => 'cb-1',
                        'data' => 'dow_3',
                        'message' => ['message_id' => 55, 'chat' => ['id' => 999888777]],
                    ],
                ])->assertStatus(200);

            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'message' => ['chat' => ['id' => 999888777], 'text' => '/setjam 21:30'],
                ])->assertStatus(200);

            $backupService = app(\App\Services\DatabaseBackupService::class);
            $schedule = $backupService->getSchedule();
            $this->assertTrue($schedule['enabled']);
            $this->assertSame('weekly', $schedule['frequency']);
            $this->assertSame(3, $schedule['day_of_week']);
            $this->assertSame('21:30', $schedule['time']);

            // 5. Cek logika isAutoBackupDue (Rabu 21:25 -> belum, Kamis 22:00 -> bukan hari Rabu, Rabu 21:30 -> due!)
            $wedBefore = \Carbon\Carbon::create(2026, 12, 2, 21, 25, 0, 'Asia/Jakarta'); // Rabu
            $thuLater = \Carbon\Carbon::create(2026, 12, 3, 22, 0, 0, 'Asia/Jakarta');  // Kamis
            $wedDue = \Carbon\Carbon::create(2026, 12, 2, 21, 30, 0, 'Asia/Jakarta');   // Rabu
            $this->assertFalse($backupService->isAutoBackupDue($wedBefore));
            $this->assertFalse($backupService->isAutoBackupDue($thuLater));
            $this->assertTrue($backupService->isAutoBackupDue($wedDue));

            // 6. Tombol inline backup_now membuat ZIP terenkripsi AES-256 & mengirim dokumen ke Telegram tanpa membocorkan sandi
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'callback_query' => [
                        'id' => 'cb-2',
                        'data' => 'backup_now',
                        'message' => ['message_id' => 55, 'chat' => ['id' => 999888777]],
                    ],
                ])->assertStatus(200);

            $files = $backupService->listBackups(5);
            $this->assertCount(1, $files);
            $zipPath = $files[0]['path'];
            $this->assertFileExists($zipPath);

            // Verifikasi ZIP benar-benar terkunci sandi: gagal dibuka tanpa sandi, sukses dengan sandi benar!
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($zipPath) === true);
            $this->assertFalse($zip->getFromIndex(0), 'Arsip backup harus gagal dibaca tanpa sandi ZIP.');
            $zip->setPassword($testZipPass);
            $sqlContent = $zip->getFromIndex(0);
            $zip->close();

            $this->assertIsString($sqlContent);
            $this->assertStringContainsString('Backup Database MBG DataReader Posyandu Desa Alastengah', $sqlContent);
            $this->assertStringContainsString('penerima', $sqlContent);

            $expectedTotal = Penerima::count();
            $this->assertGreaterThan(0, $expectedTotal);
            $this->assertSame($expectedTotal, $backupService->collectStats()['total_penerima']);

            // Pastikan sendDocument terpanggil dengan jumlah penerima akurat dan tidak pernah menampilkan teks password di caption
            \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($testZipPass, $expectedTotal) {
                if (! str_contains($request->url(), '/sendDocument')) {
                    return false;
                }
                $body = (string) $request->body();

                return str_contains($body, 'Terkunci Sandi ZIP')
                    && str_contains($body, "{$expectedTotal} Penerima")
                    && ! str_contains($body, $testZipPass);
            });

            // 7. Command artisan mbg:telegram-setup mendaftarkan webhook & perintah Bahasa Indonesia
            $this->artisan('mbg:telegram-setup', ['--url' => 'https://posyandu-alastengah.my.id'])
                ->assertExitCode(0);
            \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/setWebhook'));
            \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/setMyCommands'));
        } finally {
            if (is_dir($tmpDir)) {
                foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                    @unlink($f);
                }
                @rmdir($tmpDir);
            }
        }
    }

    public function test_custom_http_error_pages_and_network_guard_render_with_portal_theme(): void
    {
        // 1. Portal & Login sebagai guest memuat proteksi offline/lost-network mbgNetworkGuard
        $this->get('/')->assertStatus(200)->assertSee('mbg-net-overlay');
        $this->get('/login')->assertStatus(200)->assertSee('mbg-net-overlay');

        // 2. Halaman 404 kustom ramah kader dengan kode HTTP & identitas Posyandu Desa Alastengah
        $this->get('/halaman-yang-tidak-ada-uji-404')
            ->assertStatus(404)
            ->assertSee('Kode HTTP 404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Posyandu Desa Alastengah');

        // 3. Halaman 403 kustom untuk Petugas Dusun yang membuka menu khusus Super Admin
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();
        $this->actingAs($petugas)
            ->get('/pengaturan')
            ->assertStatus(403)
            ->assertSee('Kode HTTP 403')
            ->assertSee('Anda Tidak Memiliki Akses');

        // 4. Semua view error (403, 404, 419, 429, 500, 503, 4xx, 5xx) ter-render bersih tanpa error Blade
        foreach (['403', '404', '419', '429', '500', '503', '4xx', '5xx'] as $errView) {
            $html = view('errors.' . $errView)->render();
            $this->assertStringContainsString('Posyandu Desa Alastengah', $html);
            $this->assertStringContainsString('Kode HTTP', $html);
        }

        // 5. Dashboard Petugas / Super Admin juga memuat proteksi offline/lost-network mbgNetworkGuard
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200)->assertSee('mbg-net-overlay');
    }

    public function test_session_keep_alive_telegram_500_alert_and_activity_log(): void
    {
        // 1. Keep-alive endpoint butuh login & mengembalikan csrf_token baru dengan no-store
        $this->getJson('/session/keep-alive')->assertStatus(401);
        $keepAlive = $this->actingAs($this->admin)->getJson('/session/keep-alive');
        $keepAlive->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['ok', 'csrf_token']);

        // 2. Aksi penting (hapus data penerima) tercatat di ActivityLog (tanpa nama/NIK warga) dan TIDAK tampil di Pengaturan Super Admin
        $balita = Penerima::whereHas('kategori', fn ($q) => $q->where('kode', 'balita'))->firstOrFail();
        $balitaNama = $balita->nama;
        $this->actingAs($this->admin)
            ->delete("/penerima/balita/{$balita->id}")
            ->assertRedirect('/penerima/balita');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'penerima.delete',
            'user_id' => $this->admin->id,
            'summary' => 'Menghapus 1 data Balita',
        ]);

        // Super Admin tidak melihat panel Audit Log di Pengaturan (khusus Developer)
        $this->actingAs($this->admin)
            ->get('/pengaturan')
            ->assertStatus(200)
            ->assertDontSee('Riwayat Aktivitas Penting');

        // 3. Perintah /aktivitas & /kesehatan di Bot Telegram bekerja + notifikasi error 500 dengan deduplikasi 5 menit
        config([
            'backup.telegram_bot_token' => '123456:TEST_TOKEN',
            'backup.telegram_chat_id' => '999888777',
            'backup.telegram_webhook_secret' => 'webhook-secret-uji-456',
            'backup.notify_errors' => true,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => ['message_id' => 202]], 200),
        ]);

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-456')
            ->postJson('/api/telegram/backup-webhook', [
                'message' => ['chat' => ['id' => 999888777], 'text' => '/aktivitas'],
            ])
            ->assertStatus(200);

        \Illuminate\Support\Facades\Http::assertSent(function ($request) use ($balitaNama) {
            $txt = (string) ($request['text'] ?? '');

            return str_contains($request->url(), '/sendMessage')
                && str_contains($txt, 'Aktivitas Terakhir')
                && str_contains($txt, 'Menghapus 1 data Balita')
                && ! str_contains($txt, $balitaNama);
        });

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'webhook-secret-uji-456')
            ->postJson('/api/telegram/backup-webhook', [
                'message' => ['chat' => ['id' => 999888777], 'text' => '/kesehatan'],
            ])
            ->assertStatus(200);

        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            return str_contains($request->url(), '/sendMessage')
                && str_contains((string) ($request['text'] ?? ''), 'Kesehatan Sistem Aplikasi');
        });

        // Uji notifyServerError: error 500 dikirim 1x saja dalam jendela 5 menit, error 404 diabaikan
        $bot = app(\App\Services\TelegramBackupBotService::class);
        $notFoundEx = new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Not found');
        $bot->notifyServerError($notFoundEx);
        $serverEx = new \RuntimeException('Koneksi simulasi gagal');
        $bot->notifyServerError($serverEx);
        $bot->notifyServerError($serverEx); // duplikat langsung ditahan cooldown 5 menit

        $errorAlerts = collect(\Illuminate\Support\Facades\Http::recorded())
            ->filter(fn ($pair) => str_contains((string) ($pair[0]['text'] ?? ''), 'Laporan Error Server (HTTP 500)'));
        $this->assertCount(1, $errorAlerts);
    }

    public function test_developer_monitor_isolation_and_full_access_toggle(): void
    {
        // 1. Buat akun Developer via Artisan command mbg:make-developer
        $this->artisan('mbg:make-developer', [
            '--email' => 'dev@alastengah.test',
            '--password' => 'DevStrong2026!',
            '--name' => 'Developer Sistem',
        ])->assertExitCode(0);

        $dev = User::where('email', 'dev@alastengah.test')->firstOrFail();
        $this->assertSame('developer', $dev->role);
        $this->assertTrue($dev->isDeveloper());
        $this->assertFalse($dev->canAccessPosyanduData());

        // 2. Super Admin & Petugas Dusun mendapat 404 (tersembunyi total) saat membuka /dev/monitor, dan tidak melihat akun dev di Pengaturan
        $this->actingAs($this->admin)->get('/dev/monitor')->assertStatus(404);
        $this->actingAs($this->admin)->get('/pengaturan')->assertStatus(200)->assertDontSee('dev@alastengah.test');
        $this->actingAs($this->admin)->delete("/pengaturan/users/{$dev->id}")->assertStatus(404);

        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();
        $this->actingAs($petugas)->get('/dev/monitor')->assertStatus(404);

        // 3. Login sebagai Developer langsung diarahkan ke /dev/monitor (Mode Pantau Sistem Saja)
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'dev@alastengah.test',
            'password' => 'DevStrong2026!',
        ])->assertRedirect('/dev/monitor');

        // 4. Di Mode Pantau Sistem: /dev/monitor tampil tanpa data warga Posyandu & akses ke /dashboard /penerima /pengaturan diarahkan balik ke /dev/monitor
        $sampleCitizen = Penerima::firstOrFail();
        $this->actingAs($dev)
            ->get('/dev/monitor')
            ->assertStatus(200)
            ->assertSee('Pantau Sistem Aplikasi')
            ->assertSee('MONITOR ONLY')
            ->assertSee('Riwayat Aktivitas Aplikasi')
            ->assertDontSee($sampleCitizen->nama)
            ->assertDontSee($sampleCitizen->nik)
            ->assertDontSee('mbg-sidebar-timeline')
            ->assertDontSee('Export Laporan');

        $this->actingAs($dev)->get('/dashboard')->assertRedirect('/dev/monitor');
        $this->actingAs($dev)->get('/penerima/balita')->assertRedirect('/dev/monitor');
        $this->actingAs($dev)->get('/pengaturan')->assertRedirect('/dev/monitor');
        $this->actingAs($dev)->getJson('/master-ibu/search')->assertStatus(403);

        // 5. Buka Semua Akses (Full Permission Mode) -> Developer dapat membuka seluruh halaman Posyandu & Super Admin!
        $this->actingAs($dev)
            ->post('/dev/monitor/toggle-access', ['enable' => 1])
            ->assertRedirect('/dashboard');

        $this->actingAs($dev)->get('/dashboard')->assertStatus(200)->assertSee('Mode Akses Penuh Developer Aktif');
        $this->actingAs($dev)->get('/penerima/balita')->assertStatus(200)->assertSee('Data Balita');
        $this->actingAs($dev)->get('/dusun')->assertStatus(200);
        $this->actingAs($dev)->get('/pengaturan')->assertStatus(200);
        $this->actingAs($dev)->get('/dev/monitor')->assertStatus(200)->assertSee('FULL PERMISSION');

        // 6. Tutup Akses Data kembali -> akses Posyandu langsung terkunci lagi!
        $this->actingAs($dev)
            ->post('/dev/monitor/toggle-access', ['enable' => 0])
            ->assertRedirect('/dev/monitor');

        $this->actingAs($dev)->get('/dashboard')->assertRedirect('/dev/monitor');
        $this->actingAs($dev)->get('/penerima/balita')->assertRedirect('/dev/monitor');
    }

    public function test_maintenance_mode_via_developer_monitor_and_telegram_bot(): void
    {
        $maintService = app(\App\Services\MaintenanceModeService::class);
        $this->artisan('mbg:make-developer', [
            '--email' => 'dev-maint@alastengah.test',
            '--password' => 'DevMaint2026!',
            '--name' => 'Dev Pemeliharaan',
        ])->assertExitCode(0);
        $dev = User::where('email', 'dev-maint@alastengah.test')->firstOrFail();
        $petugas = User::where('email', 'krajan@posyandu.id')->firstOrFail();

        config([
            'backup.telegram_bot_token' => 'test-token-maint',
            'backup.telegram_chat_id' => '999888777',
            'backup.telegram_webhook_secret' => 'secret-maint-123',
        ]);
        \Illuminate\Support\Facades\Http::fake([
            'https://api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => ['message_id' => 77]], 200),
        ]);

        try {
            // 1. Developer mengaktifkan Mode Pemeliharaan dari /dev/monitor dengan pesan & ETA kustom
            $this->actingAs($dev)
                ->post('/dev/monitor/maintenance', [
                    'enable' => 1,
                    'message' => 'Sedang peningkatan database Posyandu Desa Alastengah.',
                    'eta' => '±10 menit',
                ])
                ->assertRedirect('/dev/monitor')
                ->assertSessionHas('warning');

            $this->assertTrue($maintService->isEnabled());

            // 2. Developer tetap bebas akses /dev/monitor, melihat banner pemeliharaan, dan tetap bisa cek portal `/`
            $this->actingAs($dev)
                ->get('/dev/monitor')
                ->assertStatus(200)
                ->assertSee('PEMELIHARAAN AKTIF')
                ->assertSee('Mode Pemeliharaan (HTTP 503) Aktif')
                ->assertDontSee('Endpoint Monitoring Uptime Eksternal');

            $this->actingAs($dev)->get('/')->assertStatus(200);

            // 3. Logout -> publik melihat HTTP 503 bergaya Portal dengan pesan & ETA kustom, API cek NIK dapat 503 JSON
            $this->post('/logout');

            $this->get('/')
                ->assertStatus(503)
                ->assertSee('Kode HTTP 503')
                ->assertSee('Sedang peningkatan database Posyandu Desa Alastengah.')
                ->assertSee('±10 menit');

            $this->postJson('/api/verifikasi-nik', ['nik' => '3513120101240001'])
                ->assertStatus(503)
                ->assertJsonPath('maintenance', true);

            // 4. Jalur anti-terkunci: /login TETAP 200 OK
            $this->get('/login')->assertStatus(200);

            // 5. Petugas Dusun & Super Admin juga mendapat halaman 503 saat pemeliharaan aktif
            $this->actingAs($petugas)->get('/dashboard')->assertStatus(503)->assertSee('Kode HTTP 503');
            $this->actingAs($this->admin)->get('/dashboard')->assertStatus(503)->assertSee('Kode HTTP 503');

            // 6. Webhook Bot Telegram TETAP bisa diakses untuk mematikan pemeliharaan via /maintenance off
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-maint-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'message' => ['chat' => ['id' => 999888777], 'text' => '/maintenance off'],
                ])
                ->assertStatus(200);

            $this->assertFalse($maintService->isEnabled());
            $this->actingAs($petugas)->get('/dashboard')->assertStatus(200);

            // 7. Bot Telegram juga bisa menyalakan kembali via /maintenance on <pesan> lalu mematikan via callback maint_off
            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-maint-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'message' => ['chat' => ['id' => 999888777], 'text' => '/maintenance on Sinkronisasi data bulanan'],
                ])
                ->assertStatus(200);

            $this->assertTrue($maintService->isEnabled());
            $this->assertSame('Sinkronisasi data bulanan', $maintService->getState()['message']);

            $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'secret-maint-123')
                ->postJson('/api/telegram/backup-webhook', [
                    'callback_query' => [
                        'id' => 'cb-maint-off',
                        'data' => 'maint_off',
                        'message' => ['message_id' => 77, 'chat' => ['id' => 999888777]],
                    ],
                ])
                ->assertStatus(200);

            $this->assertFalse($maintService->isEnabled());
        } finally {
            @unlink($maintService->filePath());
        }
    }
}

