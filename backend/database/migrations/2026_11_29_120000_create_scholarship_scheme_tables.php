<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholarship_schemes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('academic_year', 12);
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->date('registration_start')->nullable();
            $table->date('registration_end')->nullable();
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedInteger('reserve_count')->default(0);
            $table->boolean('requires_verification')->default(true);
            $table->string('status', 30)->default('draft');
            $table->json('eligibility')->nullable();
            $table->text('requirements')->nullable();
            $table->json('ranking_policy')->nullable();
            $table->json('tie_breaker_policy')->nullable();
            $table->string('current_version', 20)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('academic_year');
        });

        Schema::create('scholarship_scheme_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->string('version', 20);
            $table->string('status', 20)->default('draft');
            $table->json('configuration');
            $table->string('checksum', 64);
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['scheme_id', 'version']);
            $table->index(['scheme_id', 'status']);
        });

        Schema::create('scholarship_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('data_type', 20);
            $table->string('unit', 20)->nullable();
            $table->decimal('min_value', 16, 4)->nullable();
            $table->decimal('max_value', 16, 4)->nullable();
            $table->string('input_type', 20)->default('number');
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('source', 40)->default('application');
            $table->json('validation_rules')->nullable();
            $table->boolean('requires_document')->default(false);
            $table->boolean('is_fuzzy_input')->default(false);
            $table->boolean('is_eligibility_filter')->default(false);
            $table->boolean('visible_to_student')->default(true);
            $table->json('category_options')->nullable();
            $table->timestamps();

            $table->unique(['scheme_id', 'code']);
            $table->index(['scheme_id', 'is_active']);
        });

        Schema::create('scholarship_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->string('scope', 20)->default('total');
            $table->string('scope_value', 80)->nullable();
            $table->unsignedInteger('quota');
            $table->timestamps();

            $table->index(['scheme_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_quotas');
        Schema::dropIfExists('scholarship_criteria');
        Schema::dropIfExists('scholarship_scheme_versions');
        Schema::dropIfExists('scholarship_schemes');
    }
};
