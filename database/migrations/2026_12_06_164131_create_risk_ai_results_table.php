<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_ai_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('risk_ai_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('skill_slug', 255);
            $table->string('status', 40)->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->string('risk_level', 30)->nullable();
            $table->boolean('coverage_complete')->nullable();
            $table->json('coverage_issues')->nullable();
            $table->json('findings')->nullable();
            $table->unsignedInteger('findings_count')->default(0);
            $table->json('model_review')->nullable();
            $table->text('source_url')->nullable();
            $table->char('source_commit', 40)->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->string('issue', 255)->nullable();
            $table->timestamps();
            $table->unique(['risk_ai_run_id', 'skill_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_ai_results');
    }
};
