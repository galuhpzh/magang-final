<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePengaturanRequest extends FormRequest
{
    /**
     * Edit jam masuk/pulang default global sekolah — ISSUE.md Phase 2e.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'jam_masuk_default' => $this->normalisasiJam($this->input('jam_masuk_default')),
            'jam_pulang_default' => $this->normalisasiJam($this->input('jam_pulang_default')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jam_masuk_default' => ['required', 'date_format:H:i:s'],
            'jam_pulang_default' => ['required', 'date_format:H:i:s'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ((string) $this->input('jam_pulang_default') <= (string) $this->input('jam_masuk_default')) {
                    $validator->errors()->add(
                        'jam_pulang_default',
                        'Jam pulang default harus setelah jam masuk default.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jam_masuk_default.required' => 'Jam masuk default wajib diisi.',
            'jam_masuk_default.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
            'jam_pulang_default.required' => 'Jam pulang default wajib diisi.',
            'jam_pulang_default.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
        ];
    }

    /**
     * "07:00" → "07:00:00"; nilai lain diteruskan apa adanya.
     */
    private function normalisasiJam(mixed $jam): mixed
    {
        if (is_string($jam) && preg_match('/^\d{2}:\d{2}$/', $jam) === 1) {
            return "{$jam}:00";
        }

        return $jam;
    }
}
