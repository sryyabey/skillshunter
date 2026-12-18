<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('skill_suggestions', function (Blueprint $table) {
            $table->text('github_url')->nullable();
            $table->string('review_status', 24)->default('new')->index();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('review_error', 500)->nullable();
            $table->string('review_lease', 64)->nullable();
            $table->timestamp('review_lease_until')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skill_suggestions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('skill_id');
            $table->dropIndex(['review_status']);
            $table->dropColumn(['github_url', 'review_status', 'review_error', 'review_lease', 'review_lease_until']);
        });
    }
};
