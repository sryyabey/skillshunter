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
            $table->string('notification_email')->nullable();
            $table->timestamp('publication_notified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skill_suggestions', function (Blueprint $table) {
            $table->dropColumn(['notification_email', 'publication_notified_at']);
        });
    }
};
