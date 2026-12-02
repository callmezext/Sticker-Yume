<?php

namespace Database\Factories;

use App\Models\Sticker;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sticker>
 */
class StickerFactory extends Factory
{
    protected $model = Sticker::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(3, true),
            'pack_name' => 'Yume Pack',
            'author_name' => fake()->firstName(),
            'emojis' => 'sticker',
            'sticker_type' => 'static',
            'image_path' => 'stickers/images/sample.webp',
            'audio_path' => null,
            'audio_duration_ms' => null,
            'mime_type' => 'image/webp',
            'file_size' => 24576,
            'is_public' => true,
        ];
    }

    public function withAudio(int $durationMs = 3200): static
    {
        return $this->state(fn (): array => [
            'sticker_type' => 'audio',
            'audio_path' => 'stickers/audio/sample.ogg',
            'audio_duration_ms' => $durationMs,
        ]);
    }
}
