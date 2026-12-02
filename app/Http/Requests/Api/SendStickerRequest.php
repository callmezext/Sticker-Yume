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
            'phone' => ['nullable', 'string', 'min:10', 'max:24'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $phone = trim((string) $this->input('phone', ''));
                $hasLinkedJid = (bool) $this->user()?->whatsapp_jid;

                if ($phone === '' && ! $hasLinkedJid) {
                    $validator->errors()->add('phone', 'Isi nomor WhatsApp tujuan atau tautkan akun WhatsApp Anda terlebih dahulu.');

                    return;
                }

                if ($phone !== '' && StickerMetadataValidator::normalizeWhatsAppTarget($phone) === null) {
                    $validator->errors()->add('phone', 'Format nomor WhatsApp tidak valid (gunakan 08... atau 628...).');
                }
            },
        ];
    }
}
