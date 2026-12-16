<?php

use App\Enums\WorkAptitude;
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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('key')->nullable(false)->unique(true);
            $table->string('first_name')->nullable(false);
            $table->string('second_first_name')->nullable(true);
            $table->string('last_name')->nullable(false);
            $table->string('second_last_name')->nullable(true);
            $table->string('id_card')->nullable(false)->unique(true);
            $table->date('birthday')->nullable(false);
            $table->string('phone')->nullable(true);
            $table->string('email')->nullable(true);
            $table->string('gender')->nullable(true);
            $table->string('work_aptitude')->default(WorkAptitude::FIT->value)->nullable(false);
            $table->foreignId('ciuo_id')->nullable(true)->constrained('ciuos')->cascadeOnUpdate();
            $table->foreignId('company_id')->nullable(false)->constrained('companies')->cascadeOnDelete();
            $table->foreignId('workspace_id')->nullable(true)->constrained('workspaces')->cascadeOnUpdate();
            $table->foreignId('position_id')->nullable(true)->constrained('positions')->cascadeOnUpdate();
            $table->timestamp('hired_at')->nullable(false);
            $table->timestamp('fired_at')->nullable(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
