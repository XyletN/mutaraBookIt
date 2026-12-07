<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 30)->default('classroom')->index();
            $table->string('building');
            $table->string('floor', 20);
            $table->string('room_number', 30);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('capacity')->default(30);
            $table->json('facilities')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('qr_token', 64)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('iot_occupied')->default(false);
            $table->timestamp('iot_last_seen_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['building', 'floor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
