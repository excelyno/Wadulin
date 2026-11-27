<?php

namespace App\Http\Requests;

use App\Models\Complaint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintVerificationRequest extends FormRequest
{
    public const ACTION_ACCEPT = 'terima';

    public const ACTION_REVISE = 'revisi';

    public function authorize(): bool
    {
        return $this->user()?->can('verify', $this->complaint()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in([self::ACTION_ACCEPT, self::ACTION_REVISE])],
            // Alasan wajib saat meminta revisi.
            'note' => [
                Rule::requiredIf($this->input('action') === self::ACTION_REVISE),
                'nullable',
                'string',
                'min:10',
                'max:2000',
            ],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Pilih aksi verifikasi.',
            'action.in' => 'Aksi verifikasi tidak dikenal.',
            'note.required' => 'Alasan revisi wajib diisi.',
            'note.min' => 'Alasan revisi wajib diisi (minimal :min karakter).',
            'note.max' => 'Catatan maksimal :max karakter.',
        ];
    }

    private function complaint(): Complaint
    {
        return $this->route('complaint');
    }
}
