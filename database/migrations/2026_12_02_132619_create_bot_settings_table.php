<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('bot_name', 80)->default('YUME WA Bot');
            $table->boolean('bot_enabled')->default(false);
            $table->string('worker_url', 255)->nullable();
            $table->unsignedInteger('max_duration_seconds')->default(5);
            $table->boolean('allow_public_gallery')->default(true);
            $table->string('connection_status', 32)->default('disconnected');
            $table->timestamp('last_connected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_settings');
    }
};
