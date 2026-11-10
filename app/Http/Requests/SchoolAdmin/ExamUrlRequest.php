<?php

namespace App\Http\Requests\SchoolAdmin;

use Illuminate\Foundation\Http\FormRequest;

class ExamUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSchoolAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $hasLimit = $this->boolean('has_violation_limit');

        $this->merge([
            'exam_name' => is_string($this->exam_name) ? trim($this->exam_name) : $this->exam_name,
            'url' => is_string($this->url) ? trim($this->url) : $this->url,
            'notes' => is_string($this->notes) ? trim($this->notes) : $this->notes,
            'max_violations' => $hasLimit ? ($this->filled('max_violations') ? (int) $this->max_violations : 2) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exam_name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
            'has_violation_limit' => ['sometimes', 'boolean'],
            'max_violations' => ['nullable', 'integer', 'min:1', 'max:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exam_name.required' => 'Nama ujian wajib diisi.',
            'exam_name.max' => 'Nama ujian maksimal 120 karakter.',
            'url.required' => 'URL ujian wajib diisi.',
            'url.url' => 'Format URL tidak valid. Gunakan format lengkap seperti https://...',
            'url.max' => 'URL maksimal 2048 karakter.',
            'notes.max' => 'Catatan maksimal 500 karakter.',
            'max_violations.min' => 'Batas pelanggaran minimal 1 kali.',
            'max_violations.max' => 'Batas pelanggaran maksimal 3 kali.',
        ];
    }
}
