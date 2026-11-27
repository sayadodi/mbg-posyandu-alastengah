<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerima', function (Blueprint $table) {
            $table->index('nik_ibu', 'penerima_nik_ibu_idx');
            $table->index('nik_anak', 'penerima_nik_anak_idx');
            $table->index('nama', 'penerima_nama_idx');
            $table->index(['kategori_id', 'dusun_id', 'id'], 'penerima_kat_dusun_id_idx');
            $table->index(['kategori_id', 'jenis_kelamin'], 'penerima_kat_jk_idx');
        });

        Schema::table('master_ibu', function (Blueprint $table) {
            $table->index(['dusun_id', 'nama'], 'master_ibu_dusun_nama_idx');
        });

        Schema::table('kolom_dinamis', function (Blueprint $table) {
            $table->index(['kategori_id', 'urutan'], 'kolom_kat_urutan_idx');
        });
    }

    public function down(): void
    {
        Schema::table('penerima', function (Blueprint $table) {
            $table->dropIndex('penerima_nik_ibu_idx');
            $table->dropIndex('penerima_nik_anak_idx');
            $table->dropIndex('penerima_nama_idx');
            $table->dropIndex('penerima_kat_dusun_id_idx');
            $table->dropIndex('penerima_kat_jk_idx');
        });

        Schema::table('master_ibu', function (Blueprint $table) {
            $table->dropIndex('master_ibu_dusun_nama_idx');
        });

        Schema::table('kolom_dinamis', function (Blueprint $table) {
            $table->dropIndex('kolom_kat_urutan_idx');
        });
    }
};
