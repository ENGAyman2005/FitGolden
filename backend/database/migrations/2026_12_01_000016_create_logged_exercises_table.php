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
        Schema::create('logged_exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')
                ->constrained('workout_sessions')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('exercise_id')
                ->nullable()
                ->constrained('exercises')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('exercise_name_snapshot', 150);
            $table->enum('exercise_type_snapshot', ['weight_reps', 'bodyweight', 'duration', 'distance']);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['session_id', 'sort_order'], 'idx_lex_session_order');
            $table->index('exercise_id', 'idx_lex_exercise');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('logged_exercises');
    }
};
