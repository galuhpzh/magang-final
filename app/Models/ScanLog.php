<?php

namespace App\Models;

use App\Enums\StatusScan;
use Database\Factories\ScanLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Log scan QR — append-only, tanpa updated_at (PRD.md §7).
 *
 * @property int $id
 * @property int|null $siswa_id
 * @property int $guru_id
 * @property StatusScan $status_scan
 * @property string $ip_address
 * @property array<string, mixed> $raw_payload
 * @property Carbon|null $created_at
 */
#[Fillable([
    'siswa_id',
    'guru_id',
    'status_scan',
    'ip_address',
    'raw_payload',
])]
class ScanLog extends Model
{
    /** @use HasFactory<ScanLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'scan_logs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw_payload' => 'array',
            'status_scan' => StatusScan::class,
        ];
    }

    /**
     * Siswa yang dikenali dari token (null bila token tidak valid).
     *
     * @return BelongsTo<User, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    /**
     * Guru yang melakukan scan.
     *
     * @return BelongsTo<User, $this>
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}
