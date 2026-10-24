<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnggotaRequest extends FormRequest
{
    /**
     * Assign siswa ke kelas per tahun ajaran — ISSUE.md Phase 2b.
     * Keputusan owner: tahun ajaran teks bebas berformat YYYY/YYYY.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tahun_ajaran' => [
                'required',
                'string',
                'max:9',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $bagian = explode('/', $value);

                    if (count($bagian) !== 2 || ! ctype_digit($bagian[0]) || ! ctype_digit($bagian[1])) {
                        return;
                    }

                    [$tahunPertama, $tahunKedua] = array_map('intval', $bagian);

                    if ($tahunKedua !== $tahunPertama + 1) {
                        $fail('Tahun kedua tahun ajaran harus satu setelah tahun pertama (mis. 2025/2026).');
                    }
                },
            ],
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Siswa->value),
            ],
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
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus YYYY/YYYY (mis. 2025/2026).',
            'tahun_ajaran.max' => 'Tahun ajaran maksimal 9 karakter.',
            'siswa_ids.required' => 'Pilih minimal satu siswa.',
            'siswa_ids.min' => 'Pilih minimal satu siswa.',
            'siswa_ids.*.exists' => 'Ada siswa yang tidak ditemukan di daftar siswa.',
        ];
    }
}
