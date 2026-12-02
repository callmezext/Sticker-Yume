<?php

namespace App\Http\Requests\Api;

use App\Support\StickerMetadataValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SendStickerRequest extends FormRequest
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
            'phone' => ['required', 'string', 'min:10', 'max:20'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $phone = (string) $this->input('phone', '');
                if ($phone !== '' && StickerMetadataValidator::normalizeWhatsAppTarget($phone) === null) {
                    $validator->errors()->add('phone', 'Format nomor WhatsApp tidak valid (gunakan 08... atau 628...).');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Nomor WhatsApp tujuan wajib diisi.',
            'phone.min' => 'Nomor WhatsApp minimal 10 digit.',
        ];
    }
}
