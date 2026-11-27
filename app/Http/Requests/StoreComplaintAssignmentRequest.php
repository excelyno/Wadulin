<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Complaint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComplaintAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assign', $this->complaint()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'assigned_officer_id' => [
                'required',
                'integer',
                // Petugas harus aktif dan berada di kecamatan yang sama.
                Rule::exists('users', 'id')
                    ->where('role', UserRole::Petugas->value)
                    ->where('district_id', $this->complaint()->district_id)
                    ->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assigned_officer_id.required' => 'Pilih petugas lapangan yang akan ditugaskan.',
            'assigned_officer_id.exists' => 'Petugas tidak valid, tidak aktif, atau berasal dari kecamatan lain.',
        ];
    }

    private function complaint(): Complaint
    {
        return $this->route('complaint');
    }
}
