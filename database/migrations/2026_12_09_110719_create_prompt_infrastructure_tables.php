<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('url', 2048);
            $table->string('license', 100);
            $table->text('license_notes')->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('reuse_approved')->default(false);
            $table->timestamps();
        });
        Schema::create('prompts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prompt_source_id')->constrained()->restrictOnDelete();
            $table->string('external_id', 160);
            $table->char('source_identity', 64)->unique();
            $table->string('source_url', 2048);
            $table->string('title', 160);
            $table->string('slug', 200)->unique();
            $table->string('category', 50)->index();
            $table->string('language', 10)->default('en')->index();
            $table->text('summary');
            $table->longText('template');
            $table->json('variables')->nullable();
            $table->json('compatible_tools')->nullable();
            $table->text('sample_input')->nullable();
            $table->longText('sample_output')->nullable();
            $table->char('content_hash', 64)->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->string('quality_status', 20)->default('pending')->index();
            $table->json('quality_report')->nullable();
            $table->string('risk_status', 20)->default('pending')->index();
            $table->json('risk_report')->nullable();
            $table->timestamp('quality_reviewed_at')->nullable();
            $table->timestamp('risk_reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
        });
        Schema::create('prompt_jobs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('run_id')->index();
            $table->string('stage', 20)->index();
            $table->foreignId('prompt_source_id')->constrained()->restrictOnDelete();
            $table->foreignId('prompt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('prompt_revision')->nullable();
            $table->string('topic', 200)->nullable();
            $table->unsignedSmallInteger('result_limit')->default(20);
            $table->string('status', 20)->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->char('lease_hash', 64)->nullable();
            $table->timestamp('lease_until')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['stage', 'status', 'available_at']);
            $table->unique(['prompt_id', 'prompt_revision', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_jobs');
        Schema::dropIfExists('prompts');
        Schema::dropIfExists('prompt_sources');
    }
};
