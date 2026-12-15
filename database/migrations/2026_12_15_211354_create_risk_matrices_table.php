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
        Schema::create('risk_matrices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable(false)->references('companies')->nullOnDelete();
            $table->string('process')->nullable(true);
            $table->string('type_hazard')->nullable(true);
            $table->string('risk_factor')->nullable(false);
            $table->text('description')->nullable(false);
            $table->foreignId('position_id')->nullable(true)->references('companies')->nullOnDelete();
            $table->integer('workers_affected', unsigned: true)->default(1);
            $table->string('probability')->nullable(false);
            $table->string('consequences')->nullable(false);
            $table->jsonb('controls')->nullable(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('risk_matrices');
    }
};
