<?php

namespace App\Http\Requests\Api;

use App\Support\StickerMetadataValidator;
use Illuminate\Foundation\Http\FormRequest;

class StoreStickerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'pack_name' => ['required', 'string', 'min:2', 'max:80'],
            'author_name' => ['required', 'string', 'min:2', 'max:80'],
            'emojis' => ['nullable', 'string', 'max:32'],
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120'],
            'audio' => ['nullable', 'file', 'mimes:mp3,ogg,wav,m4a,webm', 'max:3072'],
            'audio_duration_ms' => ['nullable', 'integer', 'min:100', 'max:'.StickerMetadataValidator::MAX_AUDIO_DURATION_MS],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul stiker wajib diisi.',
            'title.min' => 'Judul stiker minimal 2 karakter.',
            'pack_name.required' => 'Nama pack stiker wajib diisi.',
            'author_name.required' => 'Nama pembuat stiker wajib diisi.',
            'image.required' => 'File gambar/GIF stiker wajib diunggah.',
            'image.mimes' => 'Format gambar harus PNG, JPG, WebP, atau GIF.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'audio.mimes' => 'Format audio harus MP3, OGG, WAV, M4A, atau WebM.',
            'audio.max' => 'Ukuran audio maksimal 3 MB.',
            'audio_duration_ms.max' => 'Durasi audio stiker maksimal 5 detik (5000 ms).',
        ];
    }
}
