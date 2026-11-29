<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_opportunities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_source_id')->constrained()->restrictOnDelete();
            $table->string('url', 2048);
            $table->char('url_hash', 64)->unique();
            $table->string('title', 500);
            $table->text('body');
            $table->timestamp('posted_at');
            $table->timestamp('fetched_at');
            $table->string('status', 20)->default('queued')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->char('lease_hash', 64)->nullable();
            $table->char('context_hash', 64)->nullable();
            $table->timestamp('lease_until')->nullable();
            $table->json('analysis')->nullable();
            $table->text('draft_text')->nullable();
            $table->string('model', 100)->nullable();
            $table->foreignId('matched_skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->text('error')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->char('review_context_hash', 64)->nullable();
            $table->text('review_note')->nullable();
            $table->string('shared_url', 2048)->nullable();
            $table->timestamp('shared_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'available_at', 'lease_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_opportunities');
    }
};
