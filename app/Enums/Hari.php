<?php

namespace App\Enums;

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
}
