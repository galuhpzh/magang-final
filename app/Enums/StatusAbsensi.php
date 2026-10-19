<?php

namespace App\Enums;

/**
 * Status kehadiran siswa — nilai selaras dengan kolom enum
 * `absensi.status` (PRD.md §7) dan tipe StatusAbsensi di frontend
 * (resources/js/types/absensi.ts).
 */
enum StatusAbsensi: string
{
    case Hadir = 'hadir';
    case Terlambat = 'terlambat';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Alpa = 'alpa';
}
