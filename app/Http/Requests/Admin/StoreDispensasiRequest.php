<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDispensasiRequest extends FormRequest
{
    /**
     * Tambah dispensasi jam pulang — ISSUE.md Phase 2e.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'jam_pulang_pengganti' => $this->normalisasiJam($this->input('jam_pulang_pengganti')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kelas_id' => ['nullable', 'integer', 'exists:kelas,id'],
            'tanggal' => ['required', 'date'],
            'jam_pulang_pengganti' => ['required', 'date_format:H:i:s'],
            'keterangan' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kelas_id.exists' => 'Kelas tidak ditemukan.',
            'tanggal.required' => 'Tanggal dispensasi wajib diisi.',
            'tanggal.date' => 'Tanggal dispensasi tidak valid.',
            'jam_pulang_pengganti.required' => 'Jam pulang pengganti wajib diisi.',
            'jam_pulang_pengganti.date_format' => 'Format jam harus HH:MM (contoh 11:30).',
            'keterangan.required' => 'Keterangan dispensasi wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ];
    }

    /**
     * "11:30" → "11:30:00"; nilai lain diteruskan.
     */
    private function normalisasiJam(mixed $jam): mixed
    {
        if (is_string($jam) && preg_match('/^\d{2}:\d{2}$/', $jam) === 1) {
            return "{$jam}:00";
        }

        return $jam;
    }
}
