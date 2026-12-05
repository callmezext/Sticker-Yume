<?php

namespace App\Http\Requests\Api;

use App\Support\StickerMetadataValidator;
use App\Support\UserRoleResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'author_name' => ['nullable', 'string', 'min:2', 'max:80'],
            'emojis' => ['nullable', 'string', 'max:32'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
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
        return [
            'title.required' => 'Judul stiker wajib diisi.',
            'title.min' => 'Judul stiker minimal 2 karakter.',
            'pack_name.required' => 'Author / nama pack stiker wajib diisi.',
            'author_name.min' => 'Watermark author minimal 2 karakter.',
        ];
    }
}
