<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLiburRequest extends FormRequest
{
    /**
     * Tambah hari libur sekolah — ISSUE.md Phase 2e.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal' => [
                'required',
                'date',
                Rule::unique('holidays', 'tanggal'),
            ],
            'keterangan' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal hari libur wajib diisi.',
            'tanggal.date' => 'Tanggal hari libur tidak valid.',
            'tanggal.unique' => 'Tanggal tersebut sudah terdaftar sebagai hari libur.',
            'keterangan.required' => 'Keterangan hari libur wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 150 karakter.',
        ];
    }
}
