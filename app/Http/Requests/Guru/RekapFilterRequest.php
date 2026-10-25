<?php

namespace App\Http\Requests\Guru;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RekapFilterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(['mapel', 'kelas'])],
            'dari' => ['nullable', 'date'],
            'sampai' => [
                'nullable',
                'date',
                Rule::when($this->filled('dari'), ['after_or_equal:dari']),
            ],
            'kelas' => ['nullable', 'integer', 'exists:kelas,id'],
            'mapel' => ['nullable', 'integer', 'exists:mata_pelajaran,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dari.date' => 'Tanggal mulai tidak valid.',
            'sampai.date' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            'kelas.exists' => 'Kelas tidak ditemukan.',
            'mapel.exists' => 'Mata pelajaran tidak ditemukan.',
        ];
    }
}
