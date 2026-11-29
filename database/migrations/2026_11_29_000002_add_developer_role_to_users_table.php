<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role VARCHAR(30) NOT NULL DEFAULT 'petugas_dusun'");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('petugas_dusun')->change();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        DB::table('users')->where('role', 'developer')->update(['role' => 'super_admin']);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'petugas_dusun') NOT NULL DEFAULT 'petugas_dusun'");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'petugas_dusun'])->default('petugas_dusun')->change();
        });
    }
};
