<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('today_reviews', function (Blueprint $table): void {
            $table->id();
            $table->date('review_date');
            $table->string('kind', 10);
            $table->unsignedTinyInteger('slot');
            $table->foreignId('skill_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('prompt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_fingerprint', 64);
            $table->string('title');
            $table->text('summary');
            $table->longText('article');
            $table->longText('test_input');
            $table->longText('test_output');
            $table->text('test_method');
            $table->string('model');
            $table->boolean('is_published')->default(false);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['review_date', 'kind', 'slot']);
            $table->unique(['review_date', 'skill_id']);
            $table->unique(['review_date', 'prompt_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('today_reviews');
    }
};
