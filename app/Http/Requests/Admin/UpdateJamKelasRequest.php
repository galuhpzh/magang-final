<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateJamKelasRequest extends FormRequest
{
    /**
     * Edit jam masuk/pulang default per kelas — Phase 2e. Kosongkan
     * keduanya agar kelas ikut jam default global sekolah.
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
            'jam_masuk_default' => ['nullable', 'date_format:H:i:s'],
            'jam_pulang_default' => ['nullable', 'date_format:H:i:s'],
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

                $masuk = $this->input('jam_masuk_default');
                $pulang = $this->input('jam_pulang_default');

                if (($masuk === null) !== ($pulang === null)) {
                    $validator->errors()->add(
                        'jam_masuk_default',
                        'Isi kedua jam, atau kosongkan keduanya agar kelas ikut jam default global.',
                    );

                    return;
                }

                if ($masuk !== null && $pulang !== null && $pulang <= $masuk) {
                    $validator->errors()->add(
                        'jam_pulang_default',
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
            'jam_masuk_default.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
            'jam_pulang_default.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
        ];
    }

    /**
     * "" atau null → null; "07:00" → "07:00:00"; nilai lain diteruskan.
     */
    private function normalisasiJam(mixed $jam): mixed
    {
        if ($jam === '' || $jam === null) {
            return null;
        }

        if (is_string($jam) && preg_match('/^\d{2}:\d{2}$/', $jam) === 1) {
            return "{$jam}:00";
        }

        return $jam;
    }
}
