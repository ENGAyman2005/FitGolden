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
        Schema::create('workout_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')
                ->constrained('workout_schedules')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('name', 100);
            $table->boolean('is_rest_day')->default(false);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['schedule_id', 'day_of_week'], 'uq_schedule_day');
            $table->index(['schedule_id', 'sort_order'], 'idx_wsd_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workout_schedule_days');
    }
};
