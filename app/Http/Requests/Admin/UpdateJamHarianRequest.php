<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateJamHarianRequest extends FormRequest
{
    /**
     * Edit jam masuk/pulang default untuk satu hari.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'jam_masuk' => $this->normalisasiJam($this->input('jam_masuk')),
            'jam_pulang' => $this->normalisasiJam($this->input('jam_pulang')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jam_masuk' => ['required', 'date_format:H:i:s'],
            'jam_pulang' => ['required', 'date_format:H:i:s'],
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

                if ((string) $this->input('jam_pulang') <= (string) $this->input('jam_masuk')) {
                    $validator->errors()->add(
                        'jam_pulang',
                        'Jam pulang harus setelah jam masuk.',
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
            'jam_masuk.required' => 'Jam masuk wajib diisi.',
            'jam_masuk.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
            'jam_pulang.required' => 'Jam pulang wajib diisi.',
            'jam_pulang.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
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
