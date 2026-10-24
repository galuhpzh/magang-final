<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Hari dalam seminggu — nilai selaras dengan kolom enum
 * `jadwal_pelajaran.hari` (PRD.md §7).
 */
enum Hari: string
{
    case Senin = 'senin';
    case Selasa = 'selasa';
    case Rabu = 'rabu';
    case Kamis = 'kamis';
    case Jumat = 'jumat';
    case Sabtu = 'sabtu';
    case Minggu = 'minggu';

    /**
     * Nama hari dari tanggal, memakai indeks ISO (Senin = 1).
     */
    public static function dariCarbon(CarbonInterface $waktu): self
    {
        return match ($waktu->dayOfWeekIso) {
            1 => self::Senin,
            2 => self::Selasa,
            3 => self::Rabu,
            4 => self::Kamis,
            5 => self::Jumat,
            6 => self::Sabtu,
            default => self::Minggu,
        };
    }
}
