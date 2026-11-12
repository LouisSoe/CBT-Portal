<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PlanOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'description' => is_string($this->description) ? trim($this->description) : $this->description,
            'is_active' => $this->boolean('is_active'),
            'billing_type' => $this->filled('billing_type') ? $this->billing_type : 'one_time',
            'max_students' => ($this->filled('max_students') && (int) $this->max_students > 0) ? (int) $this->max_students : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'duration_hours' => ['required', 'integer', 'min:1'],
            'max_students' => ['nullable', 'integer', 'min:1'],
            'billing_type' => ['nullable', 'string', 'in:one_time,annual_school'],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama paket wajib diisi.',
            'name.max' => 'Nama paket maksimal 100 karakter.',

            'duration_hours.required' => 'Durasi token wajib diisi.',
            'duration_hours.integer' => 'Durasi harus berupa angka bulat (jam).',
            'duration_hours.min' => 'Durasi minimal 1 jam.',

            'price.required' => 'Harga paket wajib diisi.',
            'price.integer' => 'Harga harus berupa angka bulat.',
            'price.min' => 'Harga minimal 0 (gratis).',

            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ];
    }
}
