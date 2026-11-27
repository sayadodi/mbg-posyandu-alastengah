<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_ibu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dusun_id')->constrained('dusun')->cascadeOnDelete();
            $table->string('nik', 16)->unique();
            $table->string('nama');
            $table->date('tanggal_lahir')->nullable();
            $table->timestamps();
        });

        Schema::table('penerima', function (Blueprint $table) {
            $table->date('tanggal_lahir_ibu')->nullable()->after('nik_ibu');
        });
    }

    public function down(): void
    {
        Schema::table('penerima', function (Blueprint $table) {
            $table->dropColumn('tanggal_lahir_ibu');
        });

        Schema::dropIfExists('master_ibu');
    }
};
