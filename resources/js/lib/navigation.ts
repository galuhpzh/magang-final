import BookOpen from '@lucide/svelte/icons/book-open';
import CalendarDays from '@lucide/svelte/icons/calendar-days';
import ChartColumn from '@lucide/svelte/icons/chart-column';
import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
import Cog from '@lucide/svelte/icons/cog';
import Layers from '@lucide/svelte/icons/layers';
import ScanLine from '@lucide/svelte/icons/scan-line';
import Users from '@lucide/svelte/icons/users';
import {
    jadwal,
    kelas,
    mataPelajaran,
    operasional,
    pengguna,
} from '@/routes/admin';
import { rekap as rekapGuru, scan, siswa as kelolaSiswa } from '@/routes/guru';
import { absen, rekap as rekapSiswa } from '@/routes/siswa';
import type { NavItem, Peran } from '@/types';

/**
 * Menu navigasi utama (sidebar desktop + dock mobile) per role — DESIGN.md §2.5.
 *
 * Tiap role hanya melihat halaman rumahnya (ISSUE.md Phase 1a):
 * siswa → Absen, guru → Scan QR, admin/superadmin → Pengguna.
 * Fase berikutnya menambah item lain sesuai cakupan role:
 * siswa → Riwayat; guru → Rekap; wali kelas → Rekap kelas;
 * admin → Data Master, Jadwal, Laporan.
 */
export function navItemsForRole(peran: Peran | null | undefined): NavItem[] {
    switch (peran) {
        case 'siswa':
            return [
                {
                    title: 'Absen',
                    href: absen(),
                    icon: ClipboardCheck,
                },
                {
                    title: 'Rekap',
                    href: rekapSiswa(),
                    icon: ChartColumn,
                },
            ];
        case 'guru':
            return [
                {
                    title: 'Scan QR',
                    href: scan(),
                    icon: ScanLine,
                },
                {
                    title: 'Kelola Siswa',
                    href: kelolaSiswa(),
                    icon: Users,
                },
                {
                    title: 'Rekap',
                    href: rekapGuru(),
                    icon: ChartColumn,
                },
            ];
        case 'admin':
        case 'superadmin':
            return [
                {
                    title: 'Pengguna',
                    href: pengguna(),
                    icon: Users,
                },
                {
                    title: 'Kelas',
                    href: kelas(),
                    icon: Layers,
                },
                {
                    title: 'Mata Pelajaran',
                    href: mataPelajaran(),
                    icon: BookOpen,
                },
                {
                    title: 'Jadwal',
                    href: jadwal(),
                    icon: CalendarDays,
                },
                {
                    title: 'Operasional',
                    href: operasional(),
                    icon: Cog,
                },
            ];
        default:
            return [];
    }
}
