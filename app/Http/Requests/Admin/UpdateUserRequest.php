<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Edit data siswa/guru — Phase 2a.
     * NIS/NIP divalidasi unique kecuali untuk record sendiri.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->targetUser();
        $siswa = $user->role === Role::Siswa;

        return [
            'name' => ['required', 'string', 'max:255'],
            'nis' => [
                $siswa ? 'required' : 'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'nis')->ignore($user->id),
            ],
            'nip' => [
                $siswa ? 'nullable' : 'required',
                'string',
                'max:20',
                Rule::unique('users', 'nip')->ignore($user->id),
            ],
            'is_wali_kelas' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * User target dari route model binding ({user}).
     */
    private function targetUser(): User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : abort(404);
    }

    /**
     * Pesan validasi Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'nis.required' => 'NIS wajib diisi untuk siswa.',
            'nip.required' => 'NIP wajib diisi untuk guru.',
            'nis.unique' => 'NIS tersebut sudah dipakai pengguna lain.',
            'nip.unique' => 'NIP tersebut sudah dipakai pengguna lain.',
        ];
    }
}
