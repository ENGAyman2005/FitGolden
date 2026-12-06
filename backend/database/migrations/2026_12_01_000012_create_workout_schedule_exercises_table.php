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
        Schema::create('workout_schedule_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_day_id')
                ->constrained('workout_schedule_days')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('exercise_id')
                ->constrained('exercises')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->unsignedSmallInteger('target_sets')->default(3);
            $table->string('target_reps', 50)->nullable();
            $table->decimal('target_weight_kg', 6, 2)->nullable();
            $table->unsignedInteger('target_duration_seconds')->nullable();
            $table->decimal('target_distance_km', 6, 3)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['schedule_day_id', 'sort_order'], 'idx_wse_day_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workout_schedule_exercises');
    }
};
