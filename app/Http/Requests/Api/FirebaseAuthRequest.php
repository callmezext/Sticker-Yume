<?php

namespace App\Http\Requests\Api;

use App\Support\TokenAbilityResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FirebaseAuthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string', 'min:20'],
            'mode' => ['nullable', 'string', Rule::in(TokenAbilityResolver::modes())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_token.required' => 'Firebase ID Token wajib dikirim.',
            'mode.in' => 'Mode token harus salah satu dari: read, edit, delete, manage.',
        ];
    }
}
