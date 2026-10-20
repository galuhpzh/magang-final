<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\Kelas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKelasRequest extends FormRequest
{
    /**
     * Edit data kelas — Phase 2b. Nama unik kecuali kelas sendiri.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $kelas = $this->targetKelas();

        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('kelas', 'nama')->ignore($kelas->id),
            ],
            'tingkat' => ['required', 'integer', 'min:1', 'max:12'],
            'jurusan_id' => ['required', 'integer', Rule::exists('jurusan', 'id')],
            'wali_kelas_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Guru->value),
            ],
            'jam_masuk_default' => ['required', 'date_format:H:i'],
            'jam_pulang_default' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * Kelas target dari route model binding ({kelas}).
     */
    private function targetKelas(): Kelas
    {
        $kelas = $this->route('kelas');

        return $kelas instanceof Kelas ? $kelas : abort(404);
    }

    /**
     * Pesan validasi Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.unique' => 'Nama kelas tersebut sudah dipakai kelas lain.',
            'tingkat.required' => 'Tingkat wajib dipilih.',
            'tingkat.min' => 'Tingkat minimal 1.',
            'tingkat.max' => 'Tingkat maksimal 12.',
            'jurusan_id.required' => 'Jurusan wajib dipilih.',
            'jurusan_id.exists' => 'Jurusan yang dipilih tidak ditemukan.',
            'wali_kelas_id.exists' => 'Wali kelas harus berupa guru yang terdaftar.',
            'jam_masuk_default.required' => 'Jam masuk wajib diisi.',
            'jam_masuk_default.date_format' => 'Format jam masuk tidak valid.',
            'jam_pulang_default.required' => 'Jam pulang wajib diisi.',
            'jam_pulang_default.date_format' => 'Format jam pulang tidak valid.',
        ];
    }
}
