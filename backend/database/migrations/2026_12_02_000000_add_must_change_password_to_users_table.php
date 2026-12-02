<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menandai akun yang kata sandinya baru direset administrator ke kata sandi
 * default. Selama flag ini aktif, pengguna wajib mengganti kata sandi sebelum
 * dapat mengakses fitur lain (ditegakkan di backend, bukan hanya frontend).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
