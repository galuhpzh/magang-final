<?php

namespace App\Http\Requests\Admin;

use App\Models\Jurusan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJurusanRequest extends FormRequest
{
    /**
     * Edit jurusan — Phase 2b. Kode unik kecuali jurusan sendiri.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $jurusan = $this->targetJurusan();

        return [
            'nama' => ['required', 'string', 'max:100'],
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('jurusan', 'kode')->ignore($jurusan->id),
            ],
        ];
    }

    /**
     * Jurusan target dari route model binding ({jurusan}).
     */
    private function targetJurusan(): Jurusan
    {
        $jurusan = $this->route('jurusan');

        return $jurusan instanceof Jurusan ? $jurusan : abort(404);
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
