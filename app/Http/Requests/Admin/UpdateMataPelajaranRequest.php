<?php

namespace App\Http\Requests\Admin;

use App\Models\MataPelajaran;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMataPelajaranRequest extends FormRequest
{
    /**
     * Edit mata pelajaran — Phase 2c. Kode unik kecuali mapel sendiri.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $mapel = $this->targetMapel();

        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_pelajaran', 'kode')->ignore($mapel->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Mapel target dari route model binding ({mapel}).
     */
    private function targetMapel(): MataPelajaran
    {
        $mapel = $this->route('mapel');

        return $mapel instanceof MataPelajaran ? $mapel : abort(404);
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
