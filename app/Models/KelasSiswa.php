<?php

namespace App\Models;

use Database\Factories\KelasSiswaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kelas_id
 * @property int $siswa_id
 * @property string $tahun_ajaran
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['kelas_id', 'siswa_id', 'tahun_ajaran'])]
class KelasSiswa extends Model
{
    /** @use HasFactory<KelasSiswaFactory> */
    use HasFactory;

    protected $table = 'kelas_siswa';

    /**
     * @return BelongsTo<Kelas, $this>
     */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}
