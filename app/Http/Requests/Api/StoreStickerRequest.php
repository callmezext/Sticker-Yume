<?php

namespace App\Http\Requests\Api;

use App\Models\BotSetting;
use App\Support\StickerMetadataValidator;
use App\Support\UserRoleResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
        $maxAudioMs = $this->maxDurationSeconds() * 1000;

        return [
            'title' => ['required', 'string', 'min:2', 'max:100'],
            'pack_name' => ['required', 'string', 'min:2', 'max:80'],
            'author_name' => ['nullable', 'string', 'min:2', 'max:80'],
            'emojis' => ['nullable', 'string', 'max:32'],
            'image' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif,mp4,webm,mov', 'max:15360'],
            'audio' => ['nullable', 'file', 'mimes:mp3,ogg,wav,m4a,webm', 'max:5120'],
            'audio_duration_ms' => ['nullable', 'integer', 'min:100', 'max:'.$maxAudioMs],
            'media_start_ms' => ['nullable', 'integer', 'min:0', 'max:600000'],
            'media_end_ms' => ['nullable', 'integer', 'min:200', 'max:600000'],
            'audio_start_ms' => ['nullable', 'integer', 'min:0', 'max:600000'],
            'audio_end_ms' => ['nullable', 'integer', 'min:200', 'max:600000'],
            'aspect_mode' => ['nullable', 'string', 'in:square,original'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $maxSeconds = $this->maxDurationSeconds();
            $maxMs = $maxSeconds * 1000;

            $this->validateTrimSpan($v, 'media_start_ms', 'media_end_ms', $maxSeconds, $maxMs, 'video');
            $this->validateTrimSpan($v, 'audio_start_ms', 'audio_end_ms', $maxSeconds, $maxMs, 'audio');

            if (! UserRoleResolver::isAdmin($this->user())) {
                $submittedAuthor = $this->input('author_name');
                if ($submittedAuthor !== null && trim((string) $submittedAuthor) !== '' && trim((string) $submittedAuthor) !== StickerMetadataValidator::DEFAULT_AUTHOR_WATERMARK) {
                    $v->errors()->add('author_name', 'Dilarang mengubah atau menghilangkan watermark ('.StickerMetadataValidator::DEFAULT_AUTHOR_WATERMARK.'). Hubungi admin jika ingin mengubah.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxSeconds = $this->maxDurationSeconds();
        $maxAudioMs = $maxSeconds * 1000;

        return [
            'title.required' => 'Judul stiker wajib diisi.',
            'title.min' => 'Judul stiker minimal 2 karakter.',
            'pack_name.required' => 'Author / nama pack stiker wajib diisi.',
            'author_name.min' => 'Watermark author minimal 2 karakter.',
            'image.required' => "File gambar, GIF, atau video (maks {$maxSeconds} detik) wajib dipilih.",
            'image.mimes' => 'Format media harus PNG, JPG, WebP, GIF, MP4, WebM, atau MOV.',
            'image.max' => 'Ukuran media maksimal 15 MB.',
            'audio.mimes' => 'Format audio/VN harus MP3, OGG, WAV, M4A, atau WebM.',
            'audio.max' => 'Ukuran audio/VN maksimal 5 MB.',
            'audio_duration_ms.max' => "Durasi audio stiker maksimal {$maxSeconds} detik ({$maxAudioMs} ms).",
        ];
    }

    private function validateTrimSpan(
        Validator $validator,
        string $startKey,
        string $endKey,
        int $maxSeconds,
        int $maxMs,
        string $label
    ): void {
        $rawStart = $this->input($startKey);
        $rawEnd = $this->input($endKey);

        if ($rawStart === null && $rawEnd === null) {
            return;
        }

        $startMs = (int) ($rawStart ?? 0);
        if ($rawEnd === null) {
            return;
        }

        $endMs = (int) $rawEnd;
        if ($endMs <= $startMs + 199) {
            $validator->errors()->add($endKey, "Waktu selesai {$label} minimal 0.2 detik setelah waktu mulai.");

            return;
        }

        if (($endMs - $startMs) > $maxMs) {
            $validator->errors()->add($endKey, "Durasi potongan {$label} maksimal {$maxSeconds} detik.");
        }
    }

    private function maxDurationSeconds(): int
    {
        return BotSetting::current()->maxDurationSeconds();
    }
}
