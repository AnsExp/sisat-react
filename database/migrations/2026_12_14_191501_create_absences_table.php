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
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable(false)->constrained('employees')->cascadeOnDelete();
            $table->date('starts_on')->nullable(false);
            $table->date('ends_on')->nullable(false);
            $table->string('cause')->nullable(false);
            $table->string('diagnosis_code', 10)->nullable(true);
            $table->text('notes')->nullable(true);
            $table->timestamps();

            $table->index(['employee_id', 'starts_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
