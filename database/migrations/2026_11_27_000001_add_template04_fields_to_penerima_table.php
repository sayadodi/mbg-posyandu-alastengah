<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerima', function (Blueprint $table) {
            $table->date('hpht')->nullable()->after('jenis_kelamin');
            $table->string('nama_anak')->nullable()->after('hpht');
            $table->string('nik_anak', 16)->nullable()->after('nama_anak');
            $table->date('tanggal_lahir_anak')->nullable()->after('nik_anak');
            $table->string('nama_ibu')->nullable()->after('tanggal_lahir_anak');
            $table->string('nik_ibu', 16)->nullable()->after('nama_ibu');
        });
    }

    public function down(): void
    {
        Schema::table('penerima', function (Blueprint $table) {
            $table->dropColumn([
                'hpht',
                'nama_anak',
                'nik_anak',
                'tanggal_lahir_anak',
                'nama_ibu',
                'nik_ibu',
            ]);
        });
    }
};
