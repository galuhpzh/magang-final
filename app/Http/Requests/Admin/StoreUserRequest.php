<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Daftar pengguna baru (siswa/guru) — Phase 2a.
     * Role dibatasi siswa/guru; akun admin dibuat lewat seeder.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->input('role');

        return [
            'role' => ['required', Rule::in([Role::Siswa->value, Role::Guru->value])],
            'name' => ['required', 'string', 'max:255'],
            'nis' => [
                $role === Role::Siswa->value ? 'required' : 'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nis'),
            ],
            'nip' => [
                $role === Role::Guru->value ? 'required' : 'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nip'),
            ],
            'password' => $this->passwordRules(),
            'is_wali_kelas' => ['sometimes', 'boolean'],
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
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran pengguna harus siswa atau guru.',
            'name.required' => 'Nama wajib diisi.',
            'nis.required' => 'NIS wajib diisi untuk siswa.',
            'nip.required' => 'NIP wajib diisi untuk guru.',
            'nis.unique' => 'NIS tersebut sudah terdaftar.',
            'nip.unique' => 'NIP tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
