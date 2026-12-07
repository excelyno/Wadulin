<?php

namespace App\Http\Requests;

use App\Models\Complaint;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitComplaintResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('submitResult', $this->complaint()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'field_note' => ['required', 'string', 'min:10', 'max:2000'],
            // Bukti kerja lapangan wajib: minimal satu foto "sesudah".
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'field_note.required' => 'Ceritakan pekerjaan yang sudah dilakukan.',
            'field_note.min' => 'Catatan kerja wajib diisi (minimal :min karakter).',
            'field_note.max' => 'Catatan kerja maksimal :max karakter.',
            'photos.required' => 'Unggah minimal 1 foto hasil kerja.',
            'photos.min' => 'Unggah minimal 1 foto hasil kerja.',
            'photos.max' => 'Maksimal 5 foto hasil kerja.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Foto harus berformat jpg, png, atau webp.',
            'photos.*.max' => 'Ukuran foto maksimal 2 MB.',
            'photos.*.uploaded' => 'Foto gagal diunggah, kemungkinan terlalu besar. Pilih foto lain atau kecilkan ukurannya.',
        ];
    }

    private function complaint(): Complaint
    {
        return $this->route('complaint');
    }
}
