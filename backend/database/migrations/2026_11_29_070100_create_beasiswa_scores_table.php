<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beasiswa_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')
                ->unique()
                ->constrained('mahasiswas')
                ->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->json('detail')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index('score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beasiswa_scores');
    }
};
