<?php

namespace App\Http\Requests;

use App\Models\ExamToken;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateExamTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'token' => is_string($this->token) ? trim(strtoupper($this->token)) : $this->token,
            'type' => is_string($this->type) ? trim(strtolower($this->type)) : $this->type,
            'student_name' => is_string($this->student_name) ? trim($this->student_name) : $this->student_name,
            'device_id' => is_string($this->device_id) ? trim($this->device_id) : $this->device_id,
            'exam_url_id' => $this->filled('exam_url_id') ? (int) $this->exam_url_id : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:10'],
            'type' => ['required', 'string', Rule::in([ExamToken::TYPE_VIOLATION, ExamToken::TYPE_EXIT])],
            'student_name' => ['nullable', 'string', 'max:120'],
            'device_id' => ['nullable', 'string', 'max:120'],
            'exam_url_id' => ['nullable', 'integer', 'exists:exam_urls,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'Token wajib diisi.',
            'token.max' => 'Token maksimal 6 karakter.',
            'type.required' => 'Tipe token wajib ditentukan (violation atau exit).',
            'type.in' => 'Tipe token hanya boleh "violation" atau "exit".',
        ];
    }
}
