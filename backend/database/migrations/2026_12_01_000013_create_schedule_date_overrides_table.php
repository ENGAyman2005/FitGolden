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
        Schema::create('schedule_date_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')
                ->constrained('workout_schedules')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->date('override_date');
            $table->boolean('is_rest_day')->default(false);
            $table->string('name', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'override_date'], 'uq_schedule_override_date');
            $table->index('override_date', 'idx_sdo_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_date_overrides');
    }
};
