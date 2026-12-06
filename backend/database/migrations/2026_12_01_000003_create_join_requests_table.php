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
        Schema::create('join_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('coach_id')
                ->constrained('users')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('coach_code_id')
                ->constrained('coach_codes')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'cancelled', 'expired'])->default('pending');
            $table->unsignedBigInteger('pending_client_id')
                ->storedAs("CASE WHEN status = 'pending' THEN client_id ELSE NULL END")
                ->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('status_updated_at')->nullable();
            $table->timestamps();

            $table->unique('pending_client_id', 'uq_pending_client_request');
            $table->index(['coach_id', 'status'], 'idx_jr_coach_status');
            $table->index(['status', 'expires_at'], 'idx_jr_status_expires');
            $table->index(['client_id', 'coach_id', 'status', 'status_updated_at'], 'idx_jr_cooldown');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('join_requests');
    }
};
