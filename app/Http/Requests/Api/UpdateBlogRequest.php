<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBlogRequest extends FormRequest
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
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'content' => ['required', 'string', 'min:5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul blog wajib diisi.',
            'title.min' => 'Judul blog minimal 3 karakter.',
            'title.max' => 'Judul blog maksimal 160 karakter.',
            'content.required' => 'Isi konten blog wajib diisi.',
            'content.min' => 'Isi konten blog minimal 5 karakter.',
        ];
    }
}
