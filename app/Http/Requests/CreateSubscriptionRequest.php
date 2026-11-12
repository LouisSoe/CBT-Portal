<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_method' => [
                'required',
                'string',
                Rule::in(['bca_va', 'bri_va', 'mandiri_va']),
            ],
            'scheduled_date' => [
                'nullable',
                'date_format:Y-m-d',
                'required_with:start_time',
            ],
            'start_time' => [
                'nullable',
                'date_format:H:i',
                'required_with:scheduled_date',
            ],
            'scheduled_start_at' => [
                'nullable',
                'date',
            ],
            'exam_url_id' => [
                'nullable',
                'integer',
                Rule::exists('exam_urls', 'id')->where(function ($query) {
                    $query->where('user_id', $this->user()?->id);
                    if ($this->user()?->school_id) {
                        $query->orWhere('school_id', $this->user()->school_id);
                    }
                }),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'scheduled_date.required_with' => 'Tanggal ujian wajib diisi jika jam mulai ditentukan.',
            'scheduled_date.date_format' => 'Format tanggal ujian harus YYYY-MM-DD.',
            'start_time.required_with' => 'Jam mulai ujian wajib diisi jika tanggal ujian ditentukan.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM (24 jam).',
        ];
    }

    /**
     * Validasi tambahan agar jadwal mulai tidak di masa lampau.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $scheduledStartAt = null;

            if ($this->filled('scheduled_date') && $this->filled('start_time')) {
                try {
                    $scheduledStartAt = Carbon::createFromFormat(
                        'Y-m-d H:i',
                        "{$this->input('scheduled_date')} {$this->input('start_time')}",
                        config('app.timezone')
                    );
                } catch (\Throwable) {
                    $validator->errors()->add('scheduled_date', 'Format tanggal dan jam mulai tidak valid.');

                    return;
                }
            } elseif ($this->filled('scheduled_start_at')) {
                try {
                    $scheduledStartAt = Carbon::parse($this->input('scheduled_start_at'));
                } catch (\Throwable) {
                    $validator->errors()->add('scheduled_start_at', 'Format jadwal mulai tidak valid.');

                    return;
                }
            }

            if ($scheduledStartAt && $scheduledStartAt->lt(now()->subMinutes(10))) {
                $validator->errors()->add('start_time', 'Jadwal mulai ujian tidak boleh di masa lampau.');
            }
        });
    }
}
