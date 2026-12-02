<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->string('fakultas', 80)->nullable()->after('nama_pt');
            $table->string('program_studi', 80)->nullable()->after('fakultas');
            $table->unsignedTinyInteger('semester')->nullable()->after('program_studi');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('mahasiswa_id')
                ->nullable()
                ->after('id')
                ->constrained('mahasiswas')
                ->nullOnDelete();
        });

        Schema::create('scholarship_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->string('application_number', 40)->unique();
            $table->string('status', 30)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->text('eligibility_notes')->nullable();
            $table->timestamps();

            $table->unique(['scheme_id', 'mahasiswa_id']);
            $table->index(['scheme_id', 'status']);
        });

        Schema::create('scholarship_application_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->foreignId('criteria_id')->constrained('scholarship_criteria')->cascadeOnDelete();
            $table->decimal('value_numeric', 16, 4)->nullable();
            $table->text('value_text')->nullable();
            $table->string('value_category', 80)->nullable();
            $table->timestamps();

            $table->unique(['application_id', 'criteria_id'], 'sav_application_criteria_unique');
        });

        Schema::create('scholarship_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->string('document_type', 60);
            $table->string('original_name', 255);
            $table->string('file_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('status', 30)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['application_id', 'status']);
        });

        Schema::create('scholarship_document_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('scholarship_documents')->cascadeOnDelete();
            $table->string('status', 30);
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_document_verifications');
        Schema::dropIfExists('scholarship_documents');
        Schema::dropIfExists('scholarship_application_values');
        Schema::dropIfExists('scholarship_applications');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mahasiswa_id');
        });

        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropColumn(['fakultas', 'program_studi', 'semester']);
        });
    }
};
