<?php

namespace App\Enums;

/**
 * Cara absensi dibuat — nilai selaras dengan kolom enum
 * `absensi.metode` (PRD.md §7).
 */
enum MetodeAbsensi: string
{
    case Qr = 'qr';
    case Manual = 'manual';
}
