<?php

namespace App\Http\Requests;

use App\Models\ExamUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExamUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        $examUrl = $this->route('exam_url');

        // Guru hanya boleh mengubah URL ujian miliknya sendiri.
        if ($examUrl instanceof ExamUrl) {
            return $examUrl->user_id === $this->user()->id;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $hasLimit = $this->boolean('has_violation_limit');

        $this->merge([
            'exam_name' => is_string($this->exam_name) ? trim($this->exam_name) : $this->exam_name,
            'url' => is_string($this->url) ? trim($this->url) : $this->url,
            'notes' => is_string($this->notes) ? trim($this->notes) : $this->notes,
            'max_violations' => $hasLimit && $this->filled('max_violations') ? (int) $this->max_violations : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'exam_name' => [
                'required',
                'string',
                'max:255',
                // Nama ujian unik per guru (bukan global).
                Rule::unique('exam_urls', 'exam_name')
                    ->where('user_id', $this->user()->id)
                    ->ignore($this->route('exam_url')?->id),
            ],
            'url' => [
                'required',
                'string',
                'max:2048',
                // URL ujian boleh menunjuk ke aplikasi pihak ketiga:
                // Google Form, Kahoot, Quizizz, dsb.
                'url',
                'starts_with:http://,https://',
            ],
            'is_active' => ['nullable', 'boolean'],
            'has_violation_limit' => ['nullable', 'boolean'],
            'max_violations' => ['nullable', 'integer', 'min:1', 'max:3'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exam_name.required' => 'Nama ujian wajib diisi.',
            'exam_name.unique' => 'Nama ujian ini sudah Anda pakai. Gunakan nama lain.',
            'exam_name.max' => 'Nama ujian maksimal 255 karakter.',

            'url.required' => 'URL ujian wajib diisi.',
            'url.url' => 'Format URL tidak valid. Contoh: https://forms.gle/xxxxx',
            'url.starts_with' => 'URL harus diawali http:// atau https://',
            'url.max' => 'URL terlalu panjang (maksimal 2048 karakter).',

            'max_violations.integer' => 'Batas pelanggaran harus berupa angka.',
            'max_violations.min' => 'Batas pelanggaran minimal 1 kali.',
            'max_violations.max' => 'Batas pelanggaran maksimal 3 kali.',

            'notes.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
