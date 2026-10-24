<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPengampuRequest extends FormRequest
{
    /**
     * Atur daftar guru pengampu per mapel (multi-select, sync penuh) — ISSUE.md Phase 2c.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'guru_ids' => ['sometimes', 'array'],
            'guru_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Guru->value),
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
            'guru_ids' => 'Daftar guru tidak valid.',
            'guru_ids.*.exists' => 'Ada guru yang tidak ditemukan di daftar guru.',
        ];
    }
}
