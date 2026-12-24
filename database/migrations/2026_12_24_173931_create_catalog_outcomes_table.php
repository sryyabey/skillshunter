<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_outcomes', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->unsignedBigInteger('record_id');
            $table->string('source_fingerprint', 64);
            $table->string('visitor', 64);
            $table->string('tool', 30);
            $table->string('outcome', 20);
            $table->timestamps();
            $table->unique(['kind', 'record_id', 'visitor', 'tool'], 'catalog_outcomes_visitor_unique');
            $table->index(['kind', 'record_id', 'source_fingerprint'], 'catalog_outcomes_source_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_outcomes');
    }
};
