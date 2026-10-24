<?php

namespace App\Models;

use Database\Factories\DispensasiJadwalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Dispensasi jam pulang (PRD.md §7): diset admin sebelum tanggal berlaku.
 * kelas_id null = berlaku untuk semua kelas.
 *
 * @property int $id
 * @property int|null $kelas_id
 * @property Carbon $tanggal
 * @property string $jam_pulang_pengganti
 * @property string $keterangan
 * @property int $dibuat_oleh
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kelas_id',
    'tanggal',
    'jam_pulang_pengganti',
    'keterangan',
    'dibuat_oleh',
])]
class DispensasiJadwal extends Model
{
    /** @use HasFactory<DispensasiJadwalFactory> */
    use HasFactory;

    protected $table = 'dispensasi_jadwal';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    /**
     * Kelas yang terpengaruh (null = semua kelas).
     *
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /**
     * Admin pembuat dispensasi.
     *
     * @return BelongsTo<User, $this>
     */
    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
