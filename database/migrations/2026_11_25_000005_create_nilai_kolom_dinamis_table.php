<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_kolom_dinamis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerima_id')->constrained('penerima')->cascadeOnDelete();
            $table->foreignId('kolom_id')->constrained('kolom_dinamis')->cascadeOnDelete();
            $table->text('nilai')->nullable();
            $table->timestamps();

            $table->unique(['penerima_id', 'kolom_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_kolom_dinamis');
    }
};

