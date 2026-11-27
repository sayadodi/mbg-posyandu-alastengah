<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerima', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dusun_id')->constrained('dusun')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori_penerima')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('nik', 20)->unique();
            $table->string('nama', 255);
            $table->date('tanggal_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->timestamps();

            $table->index(['kategori_id', 'dusun_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerima');
    }
};

