<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The vital signs no longer live on the employee: the doctor enters them in
 * every FEMO evaluation, because weight and height change too often.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('employee_vital_signs');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('employee_vital_signs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('key');
            $table->string('value');
            $table->timestamps();

            $table->index('key');
            $table->index('employee_id');
            $table->index(['employee_id', 'key']);
        });
    }
};
