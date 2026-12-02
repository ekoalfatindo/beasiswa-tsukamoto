<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuzzy_variables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->foreignId('criteria_id')->nullable()->constrained('scholarship_criteria')->nullOnDelete();
            $table->string('code', 40);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('role', 10)->default('input');
            $table->string('data_type', 20)->default('decimal');
            $table->decimal('domain_min', 16, 4);
            $table->decimal('domain_max', 16, 4);
            $table->string('unit', 20)->nullable();
            $table->string('normalization', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['scheme_id', 'code']);
            $table->index(['scheme_id', 'role']);
        });

        Schema::create('fuzzy_membership_functions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuzzy_variable_id')->constrained('fuzzy_variables')->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('label', 80);
            $table->string('type', 20);
            $table->json('parameters');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['fuzzy_variable_id', 'code']);
        });

        Schema::create('fuzzy_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('scholarship_schemes')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('operator', 10)->default('AND');
            $table->foreignId('output_membership_function_id')
                ->constrained('fuzzy_membership_functions')
                ->cascadeOnDelete();
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['scheme_id', 'code']);
            $table->index(['scheme_id', 'is_active']);
        });

        Schema::create('fuzzy_rule_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuzzy_rule_id')->constrained('fuzzy_rules')->cascadeOnDelete();
            $table->foreignId('fuzzy_variable_id')->constrained('fuzzy_variables')->cascadeOnDelete();
            $table->foreignId('fuzzy_membership_function_id')
                ->constrained('fuzzy_membership_functions')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(
                ['fuzzy_rule_id', 'fuzzy_variable_id'],
                'fuzzy_rule_conditions_rule_variable_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuzzy_rule_conditions');
        Schema::dropIfExists('fuzzy_rules');
        Schema::dropIfExists('fuzzy_membership_functions');
        Schema::dropIfExists('fuzzy_variables');
    }
};
