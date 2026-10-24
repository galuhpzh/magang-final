<?php

namespace App\Http\Requests\Guru;

use App\Enums\StatusAbsensi;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAbsensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusAbsensi::class)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
