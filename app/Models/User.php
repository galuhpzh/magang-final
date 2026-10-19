<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $nis
 * @property string|null $nip
 * @property Role|null $role
 * @property bool $is_wali_kelas
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name',
    'email',
    'password',
    'nis',
    'nip',
    'role',
    'is_wali_kelas',
    'is_active',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => Role::class,
            'is_wali_kelas' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Tujuan redirect sesuai role setelah login (ISSUE.md Phase 1a).
     * Path selaras dengan route per role di routes/web.php.
     */
    public function homeUrl(): string
    {
        return match ($this->role) {
            Role::Siswa => '/siswa/absen',
            Role::Guru => '/guru/scan',
            default => '/admin/pengguna',
        };
    }

    /**
     * Kelas yang diawasi user ini (wali kelas).
     *
     * @return HasMany<Kelas, $this>
     */
    public function kelasDiwali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /**
     * Riwayat kelas yang pernah ditempati user ini (siswa).
     *
     * @return HasMany<KelasSiswa, $this>
     */
    public function riwayatKelas(): HasMany
    {
        return $this->hasMany(KelasSiswa::class, 'siswa_id');
    }

    /**
     * Mata pelajaran yang diampu (via pivot guru_mapel).
     *
     * @return BelongsToMany<MataPelajaran, $this>
     */
    public function mataPelajaranDiampu(): BelongsToMany
    {
        return $this->belongsToMany(MataPelajaran::class, 'guru_mapel', 'guru_id', 'mapel_id');
    }

    /**
     * Penugasan mengampu (baris pivot guru_mapel).
     *
     * @return HasMany<GuruMapel, $this>
     */
    public function penugasanMapel(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'guru_id');
    }

    /**
     * Sesi jadwal yang diajar user ini.
     *
     * @return HasMany<JadwalPelajaran, $this>
     */
    public function jadwalMengajar(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'guru_id');
    }

    /**
     * Baris absensi milik user ini (siswa).
     *
     * @return HasMany<Absensi, $this>
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class, 'siswa_id');
    }

    /**
     * Token QR yang pernah dibuat untuk user ini (siswa).
     *
     * @return HasMany<AbsensiToken, $this>
     */
    public function absensiTokens(): HasMany
    {
        return $this->hasMany(AbsensiToken::class, 'siswa_id');
    }

    /**
     * Log scan yang dilakukan user ini (guru).
     *
     * @return HasMany<ScanLog, $this>
     */
    public function scanDilakukan(): HasMany
    {
        return $this->hasMany(ScanLog::class, 'guru_id');
    }

    /**
     * Absensi yang pernah diubah manual oleh user ini (guru/admin).
     *
     * @return HasMany<Absensi, $this>
     */
    public function absensiDiubah(): HasMany
    {
        return $this->hasMany(Absensi::class, 'diubah_oleh');
    }

    /**
     * Dispensasi jadwal yang dibuat user ini (admin).
     *
     * @return HasMany<DispensasiJadwal, $this>
     */
    public function dispensasiDibuat(): HasMany
    {
        return $this->hasMany(DispensasiJadwal::class, 'dibuat_oleh');
    }
}
