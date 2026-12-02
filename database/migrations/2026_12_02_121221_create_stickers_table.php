<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stickers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('pack_name', 80);
            $table->string('author_name', 80);
            $table->string('emojis', 32)->nullable();
            $table->string('sticker_type', 20)->default('static');
            $table->string('image_path');
            $table->string('audio_path')->nullable();
            $table->unsignedInteger('audio_duration_ms')->nullable();
            $table->string('mime_type', 60)->default('image/webp');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stickers');
    }
};
