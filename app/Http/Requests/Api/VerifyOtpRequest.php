<?php

namespace App\Http\Requests\Api;

use App\Support\TokenAbilityResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyOtpRequest extends FormRequest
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
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'min:2', 'max:255'],
            'mode' => ['nullable', 'string', Rule::in(TokenAbilityResolver::modes())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'code.required' => 'Kode OTP 6 digit wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
            'mode.in' => 'Mode token harus salah satu dari: read, edit, delete, manage.',
        ];
    }
}
