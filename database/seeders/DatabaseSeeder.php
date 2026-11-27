<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 4 kategori penerima wajib (bumil, busui, batita, balita) agar seluruh menu aplikasi aktif
        $this->call([
            KategoriPenerimaSeeder::class,
        ]);

        // Kredensial Super Admin dibaca dari .env (fallback hanya untuk lokal/testing; wajib ubah di produksi)
        $email = (string) env('SUPER_ADMIN_EMAIL', 'admin@posyandu.id');
        $name = (string) env('SUPER_ADMIN_NAME', 'Super Admin Posyandu');
        $password = (string) env('SUPER_ADMIN_PASSWORD', 'mbg2026');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'dusun_id' => null,
            ],
        );
    }
}
