<?php

namespace App\Models;

use App\Enums\MetodeAbsensi;
use App\Enums\StatusAbsensi;
use Database\Factories\AbsensiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $siswa_id
 * @property int $jadwal_id
 * @property Carbon $tanggal
 * @property StatusAbsensi $status
 * @property string|null $keterangan
 * @property MetodeAbsensi $metode
 * @property Carbon|null $waktu_scan
 * @property int|null $diubah_oleh
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'siswa_id',
    'jadwal_id',
    'tanggal',
    'status',
    'keterangan',
    'metode',
    'waktu_scan',
    'diubah_oleh',
])]
class Absensi extends Model
{
    /** @use HasFactory<AbsensiFactory> */
    use HasFactory;

    protected $table = 'absensi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'waktu_scan' => 'datetime',
            'status' => StatusAbsensi::class,
            'metode' => MetodeAbsensi::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    /**
     * @return BelongsTo<JadwalPelajaran, $this>
     */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_id');
    }

    /**
     * Guru yang mengubah absensi (edit manual).
     *
     * @return BelongsTo<User, $this>
     */
    public function diubahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
