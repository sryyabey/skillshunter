<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('platform', 30)->default('forum');
            $table->string('url', 2048);
            $table->string('feed_url', 2048)->nullable();
            $table->string('language', 10)->default('en');
            $table->text('topics')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('access_approved')->default(false);
            $table->text('access_notes')->nullable();
            $table->string('rules_url', 2048)->nullable();
            $table->text('rules_summary')->nullable();
            $table->string('promotion_policy', 20)->default('unknown');
            $table->timestamp('rules_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_sources');
    }
};
