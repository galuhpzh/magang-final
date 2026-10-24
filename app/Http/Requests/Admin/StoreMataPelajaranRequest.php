<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMataPelajaranRequest extends FormRequest
{
    /**
     * Tambah mata pelajaran — ISSUE.md Phase 2c.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_pelajaran', 'kode'),
            ],
            'nama' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Pesan validasi Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode mata pelajaran wajib diisi.',
            'kode.max' => 'Kode mata pelajaran maksimal 20 karakter.',
            'kode.unique' => 'Kode mata pelajaran tersebut sudah dipakai.',
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
        ];
    }
}
