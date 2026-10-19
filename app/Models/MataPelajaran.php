<?php

namespace App\Models;

use Database\Factories\MataPelajaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nama
 * @property string $kode
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nama', 'kode'])]
class MataPelajaran extends Model
{
    /** @use HasFactory<MataPelajaranFactory> */
    use HasFactory;

    protected $table = 'mata_pelajaran';

    /**
     * Guru yang mengampu mata pelajaran ini (via pivot guru_mapel).
     *
     * @return BelongsToMany<User, $this>
     */
    public function pengampu(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guru_mapel', 'mapel_id', 'guru_id');
    }

    /**
     * @return HasMany<GuruMapel, $this>
     */
    public function penugasan(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'mapel_id');
    }

    /**
     * @return HasMany<JadwalPelajaran, $this>
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'mapel_id');
    }
}
