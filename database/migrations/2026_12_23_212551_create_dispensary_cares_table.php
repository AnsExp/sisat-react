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
        Schema::create('dispensary_cares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable(false)->constrained('employees')->cascadeOnDelete();
            $table->foreignId('vital_signs_id')->nullable(false)->constrained('vital_signs')->cascadeOnDelete();
            $table->foreignId('cie_id')->nullable(false)->constrained('cies')->restrictOnDelete();
            $table->date('date');
            $table->string('type');
            $table->text('reason');
            $table->text('evaluation_physical');
            $table->string('disposition');
            $table->date('next_date')->nullable(true);
            $table->text('instructions')->nullable(true);
            // Copy of what was handed out: it does not change with the medical kit.
            $table->json('medications')->nullable(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispensary_cares');
    }
};
