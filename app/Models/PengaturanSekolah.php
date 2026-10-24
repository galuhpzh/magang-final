<?php

namespace App\Models;

use Database\Factories\PengaturanSekolahFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengaturan operasional sekolah (ISSUE.md Phase 2e): satu baris berisi
 * jam masuk/pulang default global. Kelas dengan kolom jam null ikut
 * pengaturan ini.
 *
 * @property int $id
 * @property string $jam_masuk_default
 * @property string $jam_pulang_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['jam_masuk_default', 'jam_pulang_default'])]
class PengaturanSekolah extends Model
{
    /** @use HasFactory<PengaturanSekolahFactory> */
    use HasFactory;

    protected $table = 'pengaturan_sekolah';

    /**
     * Ambil baris pengaturan tunggal (dibuat jika belum ada).
     */
    public static function utama(): self
    {
        return self::query()->first() ?? self::query()->create([
            'jam_masuk_default' => '07:00:00',
            'jam_pulang_default' => '16:00:00',
        ]);
    }
}
