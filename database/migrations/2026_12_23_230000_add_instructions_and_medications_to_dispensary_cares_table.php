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
        Schema::table('dispensary_cares', function (Blueprint $table) {
            $table->text('instructions')->nullable(true);
            // Copy of what was handed out: it does not change with the medical kit.
            $table->json('medications')->nullable(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dispensary_cares', function (Blueprint $table) {
            $table->dropColumn(['instructions', 'medications']);
        });
    }
};
