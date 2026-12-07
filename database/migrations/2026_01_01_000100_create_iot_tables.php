<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('device_uid', 80)->unique();
            $table->string('token_hash');
            $table->string('token_last_four', 4)->nullable();
            $table->string('status', 20)->default('offline')->index();
            $table->string('firmware_version', 50)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_occupancy_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('iot_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('iot_device_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30)->index();
            $table->boolean('occupied')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
        });

        Schema::create('room_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('iot_device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index();
            $table->string('previous_status', 20)->nullable();
            $table->string('source', 20)->default('system');
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['room_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_status_logs');
        Schema::dropIfExists('iot_logs');
        Schema::dropIfExists('iot_devices');
    }
};
