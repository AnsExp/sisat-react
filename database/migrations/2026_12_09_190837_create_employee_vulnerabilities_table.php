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
        Schema::create('employee_vulnerabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->nullable(false)->references('employees')->cascadeOnDelete();
            $table->foreignId('vulnerability_group_id')->nullable(false)->references('vulnerability_groups')->cascadeOnDelete();
            $table->date('valid_from')->nullable(false);
            $table->date('valid_to')->nullable(true);
            $table->text('notes')->nullable(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_vulnerabilities');
    }
};
