<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('nama_pt', 120);
            $table->string('nim', 30)->unique();
            $table->string('alamat', 255);
            $table->string('telp', 25);
            $table->decimal('ipk', 3, 2);
            $table->unsignedBigInteger('penghasilan_ortu');
            $table->timestamps();

            $table->index('nama');
            $table->index('nama_pt');
            $table->index('ipk');
            $table->index('penghasilan_ortu');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswas');
    }
};
