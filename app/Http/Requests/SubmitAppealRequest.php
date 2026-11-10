<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitAppealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'token' => is_string($this->token) ? trim(strtoupper($this->token)) : $this->token,
            'student_name' => is_string($this->student_name) ? trim($this->student_name) : $this->student_name,
            'reason' => is_string($this->reason) ? trim($this->reason) : $this->reason,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:64'],
            'student_name' => ['required', 'string', 'max:120'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'Token wajib diisi.',
            'student_name.required' => 'Nama siswa wajib diisi.',
            'reason.required' => 'Alasan permohonan banding wajib diisi.',
            'reason.min' => 'Alasan permohonan banding minimal 5 karakter.',
            'reason.max' => 'Alasan permohonan banding maksimal 1000 karakter.',
        ];
    }
}
