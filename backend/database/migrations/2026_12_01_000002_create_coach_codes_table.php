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
        Schema::create('coach_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('code', 20)->unique('uq_coach_codes_code');
            $table->enum('status', ['active', 'revoked'])->default('active');
            $table->unsignedBigInteger('active_coach_id')
                ->storedAs("CASE WHEN status = 'active' THEN coach_id ELSE NULL END")
                ->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('invalidated_at')->nullable();

            $table->unique('active_coach_id', 'uq_active_coach_code');
            $table->index(['coach_id', 'status'], 'idx_coach_codes_coach_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coach_codes');
    }
};
