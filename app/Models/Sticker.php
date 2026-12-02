<?php

namespace App\Models;

use Database\Factories\StickerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Sticker extends Model
{
    /** @use HasFactory<StickerFactory> */
    use HasFactory;

    protected $table = 'stickers';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'pack_name',
        'author_name',
        'emojis',
        'sticker_type',
        'image_path',
        'audio_path',
        'audio_duration_ms',
        'mime_type',
        'file_size',
        'is_public',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'audio_duration_ms' => 'integer',
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function audioUrl(): ?string
    {
        return $this->audio_path ? Storage::disk('public')->url($this->audio_path) : null;
    }
}
