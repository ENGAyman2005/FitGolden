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
        Schema::create('workout_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('coach_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('relationship_id')
                ->nullable()
                ->constrained('coach_client_relationships')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('name', 150);
            $table->enum('type', ['personal', 'coach_assigned']);
            $table->enum('status', ['active', 'frozen', 'replaced', 'archived'])->default('active');
            $table->unsignedBigInteger('active_client_id')
                ->storedAs("CASE WHEN status = 'active' THEN client_id ELSE NULL END")
                ->nullable();
            $table->timestamps();

            $table->unique('active_client_id', 'uq_active_client_schedule');
            $table->index(['client_id', 'status'], 'idx_ws_client_status');
            $table->index('relationship_id', 'idx_ws_relationship');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workout_schedules');
    }
};
