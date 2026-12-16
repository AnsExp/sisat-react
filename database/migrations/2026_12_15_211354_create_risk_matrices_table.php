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
        // One row per version of the matrix of a company; the hazards hang from it.
        Schema::create('risk_matrices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('version', 20);
            $table->date('evaluated_on');
            $table->date('review_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'version']);
        });

        Schema::create('hazards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_matrix_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->string('process')->nullable();
            $table->string('hazard_type');
            $table->string('risk_factor');
            $table->text('description');
            $table->unsignedInteger('exposed_workers')->default(1);
            $table->string('probability');
            $table->string('consequence');
            // Follows from probability and consequence; stored to filter and count by level.
            $table->string('risk_level')->index();
            $table->json('controls')->nullable();
            $table->string('responsible')->nullable();
            $table->date('target_date')->nullable();
            $table->string('status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hazards');
        Schema::dropIfExists('risk_matrices');
    }
};
