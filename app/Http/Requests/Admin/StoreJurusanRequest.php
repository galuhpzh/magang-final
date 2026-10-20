<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJurusanRequest extends FormRequest
{
    /**
     * Tambah jurusan baru — ISSUE.md Phase 2b.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('jurusan', 'kode')],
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
            'nama.required' => 'Nama jurusan wajib diisi.',
            'kode.required' => 'Kode jurusan wajib diisi.',
            'kode.max' => 'Kode jurusan maksimal 20 karakter.',
            'kode.unique' => 'Kode jurusan tersebut sudah dipakai jurusan lain.',
        ];
    }
}
