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
        Schema::create('workout_template_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')
                ->constrained('workout_templates')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('name', 100);
            $table->boolean('is_rest_day')->default(false);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['template_id', 'day_of_week'], 'uq_template_day');
            $table->index(['template_id', 'sort_order'], 'idx_wtd_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workout_template_days');
    }
};
