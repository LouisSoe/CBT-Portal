<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyActivationRequest extends FormRequest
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'Token wajib diisi.',
            'token.max' => 'Format token tidak valid.',

            'student_name.required' => 'Nama siswa wajib diisi.',
            'student_name.max' => 'Nama siswa maksimal 120 karakter.',
        ];
    }
}
