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
        Schema::create('medical_kits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('medication');
            $table->string('presentation');
            $table->string('unit');
            $table->unsignedInteger('min_stock')->default(1);
            // Empty until its first movement.
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'medication', 'presentation', 'unit']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_kits');
    }
};
