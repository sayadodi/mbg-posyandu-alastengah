<?php

namespace Database\Seeders;

use App\Models\KategoriPenerima;
use Illuminate\Database\Seeder;

class KategoriPenerimaSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'kode' => 'bumil',
                'nama' => 'Ibu Hamil',
                'keterangan' => 'Wanita hamil penerima MBG',
            ],
            [
                'kode' => 'busui',
                'nama' => 'Ibu Menyusui',
                'keterangan' => 'Wanita menyusui penerima MBG',
            ],
            [
                'kode' => 'batita',
                'nama' => 'Batita',
                'keterangan' => 'Anak usia di bawah 3 tahun',
            ],
            [
                'kode' => 'balita',
                'nama' => 'Balita',
                'keterangan' => 'Anak usia di bawah 5 tahun',
            ],
        ];

        foreach ($categories as $item) {
            KategoriPenerima::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'keterangan' => $item['keterangan'],
                ]
            );
        }
    }
}

