<?php

namespace App\Http\Requests\Admin;

use App\Enums\Hari;
use App\Enums\Role;
use App\Models\JadwalPelajaran;
use App\Services\JadwalService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateJadwalRequest extends FormRequest
{
    /**
     * Edit slot jadwal — Phase 2d. Validasi sama seperti store, dengan
     * kecualian slot sendiri pada cek jam mulai ganda.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'jam_mulai' => $this->normalisasiJam($this->input('jam_mulai')),
            'jam_selesai' => $this->normalisasiJam($this->input('jam_selesai')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mapel_id' => ['required', 'integer', Rule::exists('mata_pelajaran', 'id')],
            'guru_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', Role::Guru->value),
            ],
            'hari' => [
                'required',
                Rule::in(array_map(fn (Hari $hari) => $hari->value, Hari::cases())),
            ],
            'jam_mulai' => ['required', 'date_format:H:i:s'],
            'jam_selesai' => ['required', 'date_format:H:i:s'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $jadwal = $this->targetJadwal();
                $guruId = (int) $this->input('guru_id');
                $mapelId = (int) $this->input('mapel_id');
                $hari = (string) $this->input('hari');
                $mulai = (string) $this->input('jam_mulai');

                $pengampu = DB::table('guru_mapel')
                    ->where('guru_id', $guruId)
                    ->where('mapel_id', $mapelId)
                    ->exists();

                if (! $pengampu) {
                    $validator->errors()->add(
                        'guru_id',
                        'Guru tersebut bukan pengampu mata pelajaran yang dipilih.',
                    );

                    return;
                }

                if ((string) $this->input('jam_selesai') <= $mulai) {
                    $validator->errors()->add('jam_selesai', 'Jam selesai harus setelah jam mulai.');

                    return;
                }

                $duplikat = JadwalPelajaran::query()
                    ->where('kelas_id', (int) $this->input('kelas_id'))
                    ->where('hari', $hari)
                    ->where('jam_mulai', $mulai)
                    ->where('id', '!=', $jadwal->id)
                    ->exists();

                if ($duplikat) {
                    $validator->errors()->add(
                        'jam_mulai',
                        'Kelas tersebut sudah memiliki jadwal pada jam mulai yang sama.',
                    );
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $service = app(JadwalService::class);
                $bentrok = $service->cariBentrok(
                    [
                        'kelas_id' => (int) $this->input('kelas_id'),
                        'guru_id' => (int) $this->input('guru_id'),
                        'hari' => (string) $this->input('hari'),
                        'jam_mulai' => (string) $this->input('jam_mulai'),
                        'jam_selesai' => (string) $this->input('jam_selesai'),
                    ],
                    $this->targetJadwal()->id,
                );

                if ($bentrok !== []) {
                    $validator->errors()->add('bentrok', $service->susunPesanBentrok($bentrok));
                }
            },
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
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'kelas_id.exists' => 'Kelas tidak ditemukan.',
            'mapel_id.required' => 'Mata pelajaran wajib dipilih.',
            'mapel_id.exists' => 'Mata pelajaran tidak ditemukan.',
            'guru_id.required' => 'Guru wajib dipilih.',
            'guru_id.exists' => 'Guru tidak ditemukan atau bukan berstatus guru.',
            'hari.required' => 'Hari wajib dipilih.',
            'hari.in' => 'Hari tidak dikenal.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam harus HH:MM (contoh 07:00).',
        ];
    }

    /**
     * Slot target dari route model binding ({jadwal}).
     */
    private function targetJadwal(): JadwalPelajaran
    {
        $jadwal = $this->route('jadwal');

        return $jadwal instanceof JadwalPelajaran ? $jadwal : abort(404);
    }

    /**
     * "07:00" → "07:00:00"; nilai lain diteruskan apa adanya.
     */
    private function normalisasiJam(mixed $jam): mixed
    {
        if (is_string($jam) && preg_match('/^\d{2}:\d{2}$/', $jam) === 1) {
            return "{$jam}:00";
        }

        return $jam;
    }
}
