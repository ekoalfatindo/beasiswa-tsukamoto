<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('committee_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('scholarship_assessments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('recommendation', 30);
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_id', 'user_id']);
        });

        Schema::create('committee_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('scholarship_assessments')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('scholarship_applications')->cascadeOnDelete();
            $table->string('system_status', 30);
            $table->string('final_status', 30);
            $table->string('reason', 120)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->decimal('before_score', 6, 2)->nullable();
            $table->unsignedInteger('before_rank')->nullable();
            $table->unsignedInteger('after_rank')->nullable();
            $table->timestamps();

            $table->index(['assessment_id', 'final_status']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['entity_type', 'entity_id']);
            $table->index('action');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('committee_decisions');
        Schema::dropIfExists('committee_reviews');
    }
};
