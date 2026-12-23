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
        Schema::create('medical_kit_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_kit_id')->constrained('medical_kits')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            // Signed: positive comes in, negative goes out.
            $table->integer('quantity');
            // Stock left after the movement.
            $table->unsignedInteger('balance');
            $table->text('notes')->nullable(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_kit_movements');
    }
};
