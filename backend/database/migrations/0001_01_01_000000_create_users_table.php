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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20)->unique('uq_users_phone');
            $table->string('password', 255);
            $table->enum('role', ['owner', 'coach', 'client']);
            $table->enum('account_status', ['active', 'deactivated'])->default('active');
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamps();

            $table->index(['role', 'account_status'], 'idx_users_role_status');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
