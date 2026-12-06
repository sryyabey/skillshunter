<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_ai_runs', function (Blueprint $table): void {
            $table->id();
            $table->char('run_key', 64)->unique();
            $table->string('model', 100);
            $table->string('policy_version', 80);
            $table->string('status', 20)->index();
            $table->unsignedInteger('total');
            $table->unsignedInteger('completed');
            $table->unsignedInteger('remaining');
            $table->json('states');
            $table->string('current_slug', 255)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('worker_updated_at')->nullable();
            $table->timestamp('observed_at');
            $table->timestamp('synced_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_ai_runs');
    }
};
