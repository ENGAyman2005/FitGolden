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
        Schema::create('coach_client_relationships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('client_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->enum('status', ['active', 'terminated'])->default('active');
            $table->unsignedBigInteger('active_client_id')
                ->storedAs("CASE WHEN status = 'active' THEN client_id ELSE NULL END")
                ->nullable();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('ended_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->enum('ended_reason', [
                'by_coach',
                'by_client',
                'by_owner',
                'coach_deactivated',
                'coach_deleted',
                'client_deactivated',
                'client_deleted',
            ])->nullable();
            $table->timestamps();

            $table->unique('active_client_id', 'uq_active_relationship_client');
            $table->index(['coach_id', 'status'], 'idx_ccr_coach_status');
            $table->index(['client_id', 'status'], 'idx_ccr_client_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coach_client_relationships');
    }
};
