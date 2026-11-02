<?php

namespace App\Models;

use App\Enums\Hari;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Jam masuk/pulang default sekolah untuk satu hari. Kelas dengan jam
 * khusus tetap menang atas pengaturan ini; kelas tanpa jam khusus
 * memakai jam harian, lalu jatuh ke pengaturan global bila hari belum
 * diatur.
 *
 * @property int $id
 * @property Hari $hari
 * @property string $jam_masuk
 * @property string $jam_pulang
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['hari', 'jam_masuk', 'jam_pulang'])]
class PengaturanJamHarian extends Model
{
    protected $table = 'pengaturan_jam_harian';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari' => Hari::class,
        ];
    }

    /**
     * Nama hari berhuruf kapital di awal untuk tampilan.
     */
    public function labelHari(): string
    {
        return ucfirst($this->hari->value);
    }
}
