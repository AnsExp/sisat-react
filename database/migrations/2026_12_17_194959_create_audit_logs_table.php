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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Nullable and set to null on delete: the trail outlives the user
            // or company that made it.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Null for the records of no company (users, catalogs).
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('table');
            $table->unsignedBigInteger('record_id');
            $table->string('action');
            $table->string('ip_address')->nullable();
            $table->text('agent')->nullable();
            // No old data on create, no new data on delete.
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->index(['company_id', 'created_at']);
            $table->index(['table', 'record_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
