<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarship_quota_allocations', function (Blueprint $table) {
            $table->json('scope_detail')->nullable()->after('scholarship_quota_id');
        });
    }

    public function down(): void
    {
        Schema::table('scholarship_quota_allocations', function (Blueprint $table) {
            $table->dropColumn('scope_detail');
        });
    }
};
