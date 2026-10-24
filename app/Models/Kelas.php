<?php

namespace App\Models;

use Database\Factories\KelasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nama
 * @property int $tingkat
 * @property int $jurusan_id
 * @property int|null $wali_kelas_id
 * @property string|null $jam_masuk_default
 * @property string|null $jam_pulang_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'nama',
    'tingkat',
    'jurusan_id',
    'wali_kelas_id',
    'jam_masuk_default',
    'jam_pulang_default',
])]
class Kelas extends Model
{
    /** @use HasFactory<KelasFactory> */
    use HasFactory;

    protected $table = 'kelas';

    /**
     * @return BelongsTo<Jurusan, $this>
     */
    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    /**
     * Guru yang mengawasi kelas ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_kelas_id');
    }

    /**
     * Riwayat keanggotaan siswa di kelas ini.
     *
     * @return HasMany<KelasSiswa, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(KelasSiswa::class);
    }

    /**
     * Sesi jadwal pelajaran kelas ini.
     *
     * @return HasMany<JadwalPelajaran, $this>
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class);
    }

    /**
     * Dispensasi jam pulang khusus kelas ini.
     *
     * @return HasMany<DispensasiJadwal, $this>
     */
    public function dispensasi(): HasMany
    {
        return $this->hasMany(DispensasiJadwal::class);
    }
}
