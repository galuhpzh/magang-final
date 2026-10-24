<?php

namespace App\Models;

use Database\Factories\AbsensiTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $siswa_id
 * @property int $jadwal_id
 * @property string $token
 * @property Carbon $tanggal
 * @property Carbon $expires_at
 * @property bool $is_used
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'siswa_id',
    'jadwal_id',
    'token',
    'tanggal',
    'expires_at',
    'is_used',
])]
class AbsensiToken extends Model
{
    /** @use HasFactory<AbsensiTokenFactory> */
    use HasFactory;

    protected $table = 'absensi_tokens';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
            'expires_at' => 'datetime',
            'is_used' => 'boolean',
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
}
