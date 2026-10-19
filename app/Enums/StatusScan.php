<?php

namespace App\Enums;

/**
 * Hasil percobaan scan QR — nilai selaras dengan kolom enum
 * `scan_logs.status_scan` (PRD.md §7). Semua percobaan dicatat,
 * termasuk yang gagal.
 */
enum StatusScan: string
{
    case Success = 'success';
    case Expired = 'expired';
    case Used = 'used';
    case Duplicate = 'duplicate';
    case Invalid = 'invalid';
}
