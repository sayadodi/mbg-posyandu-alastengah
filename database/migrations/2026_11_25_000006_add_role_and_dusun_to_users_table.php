<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'petugas_dusun'])
                ->default('petugas_dusun')
                ->after('password');
            $table->foreignId('dusun_id')
                ->nullable()
                ->after('role')
                ->constrained('dusun')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dusun_id');
            $table->dropColumn('role');
        });
    }
};

