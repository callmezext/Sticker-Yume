<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStickerRequest extends FormRequest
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
        ];
    }
}
