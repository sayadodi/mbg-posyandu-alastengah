<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kolom_dinamis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_penerima')->cascadeOnDelete();
            $table->string('nama_kolom', 100);
            $table->enum('tipe_data', ['text', 'number', 'date', 'select'])->default('text');
            $table->text('opsi')->nullable();
            $table->boolean('wajib')->default(false);
            $table->integer('urutan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kolom_dinamis');
    }
};

