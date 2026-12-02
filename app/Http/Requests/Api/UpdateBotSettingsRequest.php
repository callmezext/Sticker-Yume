<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBotSettingsRequest extends FormRequest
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
            'bot_name' => ['required', 'string', 'min:2', 'max:80'],
            'bot_phone' => ['nullable', 'string', 'min:10', 'max:24'],
            'worker_url' => ['nullable', 'url', 'max:255'],
            'max_duration_seconds' => ['required', 'integer', 'min:1', 'max:10'],
            'allow_public_gallery' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bot_name.required' => 'Nama bot wajib diisi.',
            'worker_url.url' => 'URL worker harus valid (contoh: http://192.168.1.105:4010).',
            'max_duration_seconds.min' => 'Durasi maksimal minimal 1 detik.',
            'max_duration_seconds.max' => 'Durasi maksimal untuk stiker WhatsApp maksimal 10 detik.',
        ];
    }
}
