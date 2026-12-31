<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_removal_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->string('skill_slug');
            $table->string('skill_title');
            $table->string('name', 100);
            $table->string('email');
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_removal_requests');
    }
};
