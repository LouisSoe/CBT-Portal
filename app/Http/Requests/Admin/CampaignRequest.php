<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
            'code' => is_string($this->code) ? strtoupper(trim($this->code)) : $this->code,
            'banner_message' => is_string($this->banner_message) ? trim($this->banner_message) : $this->banner_message,
            'description' => is_string($this->description) ? trim($this->description) : $this->description,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $campaignId = $this->route('campaign')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('promotional_campaigns', 'code')->ignore($campaignId),
            ],
            'type' => ['required', 'string', 'in:registration_trial'],
            'banner_message' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_hours' => ['required', 'integer', 'min:1'],
            'max_students' => ['required', 'integer', 'min:1'],
            'max_claims' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kampanye wajib diisi.',
            'code.required' => 'Kode unik kampanye wajib diisi.',
            'code.unique' => 'Kode kampanye ini sudah digunakan.',
            'duration_hours.required' => 'Durasi jam ujian wajib diisi.',
            'max_students.required' => 'Kapasitas maksimal siswa wajib diisi.',
            'ends_at.after_or_equal' => 'Tanggal berakhir tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
