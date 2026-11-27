<?php

namespace Tests\Feature;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\MasterIbu;
use App\Models\Penerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_only_creates_super_admin_and_all_pages_work_on_empty_database(): void
    {
        $this->seed();

        // Hanya 1 akun Super Admin + 4 kategori sistem wajib; Dusun, Penerima, Master Ibu kosong
        $this->assertSame(1, User::count());
        $this->assertSame(4, KategoriPenerima::count());
        $this->assertSame(0, Dusun::count());
        $this->assertSame(0, Penerima::count());
        $this->assertSame(0, MasterIbu::count());

        $admin = User::where('email', 'admin@posyandu.id')->firstOrFail();
        $this->assertTrue($admin->isSuperAdmin());

        // Halaman publik & redirect auth berjalan mulus saat 0 data
        $this->get('/')->assertStatus(200)->assertSee('Posyandu Desa Alastengah');
        $this->get('/cakupan')->assertStatus(200);
        $this->get('/panduan')->assertStatus(200);
        $this->get('/dashboard')->assertRedirect('/login');

        // Seluruh halaman admin berjalan mulus saat database masih kosong
        foreach ([
            '/dashboard',
            '/penerima/balita',
            '/penerima/batita',
            '/penerima/bumil',
            '/penerima/busui',
            '/master-ibu',
            '/dusun',
            '/kolom',
            '/export',
            '/pengaturan',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertStatus(200);
        }
    }
}
