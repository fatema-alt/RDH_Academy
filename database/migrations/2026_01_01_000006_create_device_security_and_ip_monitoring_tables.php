<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registered_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_token_hash', 128)->index();
            $table->string('device_name');
            $table->text('user_agent')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('registered_at');
            $table->timestamp('last_active_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'device_token_hash']);
        });

        Schema::create('device_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_token_hash', 128)->index();
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('active_playback_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registered_device_id')->nullable()->constrained('registered_devices')->nullOnDelete();
            $table->string('session_token', 128)->unique();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('last_heartbeat_at');
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 40)->nullable(); // manual, replaced, expired, completed
            $table->timestamps();
        });

        Schema::create('ip_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('registered_device_id')->nullable()->constrained('registered_devices')->nullOnDelete();
            $table->string('device_session_id')->nullable();
            $table->string('previous_ip', 45)->nullable();
            $table->string('current_ip', 45);
            $table->string('event', 60);
            $table->string('risk_level', 20)->default('low');
            $table->boolean('alert_generated')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_change_logs');
        Schema::dropIfExists('active_playback_sessions');
        Schema::dropIfExists('device_otps');
        Schema::dropIfExists('registered_devices');
    }
};
