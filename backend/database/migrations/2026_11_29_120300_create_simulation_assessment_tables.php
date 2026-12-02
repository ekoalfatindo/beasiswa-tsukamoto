<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuzzy_simulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->constrained('scholarship_scheme_versions')->nullOnDelete();
            $table->string('name', 120);
            $table->json('parameters')->nullable();
            $table->json('configuration_snapshot');
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedInteger('candidate_count')->default(0);
            $table->json('summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scheme_id', 'created_at']);
        });

        Schema::create('fuzzy_simulation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_id')->constrained('fuzzy_simulations')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->decimal('score', 6, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('status', 30);
            $table->json('detail');
            $table->timestamps();

            $table->unique(['simulation_id', 'application_id']);
            $table->index(['simulation_id', 'rank']);
        });

        Schema::create('scholarship_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->foreignId('scheme_version_id')->constrained('scholarship_scheme_versions')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 30)->default('running');
            $table->json('configuration_snapshot');
            $table->json('input_snapshot')->nullable();
            $table->unsignedInteger('quota')->default(0);
            $table->json('ranking_policy')->nullable();
            $table->unsignedInteger('candidate_count')->default(0);
            $table->json('summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['scheme_id', 'version']);
            $table->index(['scheme_id', 'status']);
        });

        Schema::create('scholarship_assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('scholarship_assessments')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->decimal('score', 6, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            $table->string('status', 30);
            $table->json('detail');
            $table->timestamps();

            $table->unique(['assessment_id', 'application_id'], 'sar_assessment_application_unique');
            $table->index(['assessment_id', 'rank']);
        });

        Schema::create('scholarship_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('scholarship_assessments')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->unsignedInteger('rank');
            $table->decimal('score', 6, 2)->nullable();
            $table->string('status', 30);
            $table->boolean('is_tie')->default(false);
            $table->timestamps();

            $table->unique(['assessment_id', 'application_id']);
            $table->index(['assessment_id', 'rank']);
        });

        Schema::create('scholarship_quota_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('scholarship_assessments')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->foreignId('scholarship_quota_id')->nullable()->constrained('scholarship_quotas')->nullOnDelete();
            $table->string('status', 30);
            $table->timestamp('allocated_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'application_id'], 'sqa_assessment_application_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_quota_allocations');
        Schema::dropIfExists('scholarship_rankings');
        Schema::dropIfExists('scholarship_assessment_results');
        Schema::dropIfExists('scholarship_assessments');
        Schema::dropIfExists('fuzzy_simulation_results');
        Schema::dropIfExists('fuzzy_simulations');
    }
};
