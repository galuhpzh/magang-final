import BookOpen from '@lucide/svelte/icons/book-open';
import CalendarDays from '@lucide/svelte/icons/calendar-days';
import ChartColumn from '@lucide/svelte/icons/chart-column';
import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
import Cog from '@lucide/svelte/icons/cog';
import Layers from '@lucide/svelte/icons/layers';
import ScanLine from '@lucide/svelte/icons/scan-line';
import UserRound from '@lucide/svelte/icons/user-round';
import Users from '@lucide/svelte/icons/users';
import {
    jadwal,
    kelas,
    mataPelajaran,
    operasional,
    pengguna,
} from '@/routes/admin';
import { rekap as rekapGuru, scan, siswa as kelolaSiswa } from '@/routes/guru';
import { edit as editProfile } from '@/routes/profile';
import { absen, rekap as rekapSiswa } from '@/routes/siswa';
import type { NavItem, Peran } from '@/types';

const akunItem: NavItem = {
    title: 'Akun',
    href: editProfile(),
    icon: UserRound,
};

/**
 * Menu navigasi utama untuk sidebar desktop per role.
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
                akunItem,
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
                akunItem,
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
                akunItem,
            ];
        default:
            return [];
    }
}

/**
 * Item yang tampil langsung di dock mobile.
 *
 * Maksimal empat item agar label tetap nyaman disentuh; item lain
 * dipindahkan ke sheet "Lainnya" lewat overflowNavItemsForRole().
 */
export function mobileNavItemsForRole(
    peran: Peran | null | undefined,
): NavItem[] {
    switch (peran) {
        case 'siswa':
            return [
                { title: 'Absen', href: absen(), icon: ClipboardCheck },
                { title: 'Rekap', href: rekapSiswa(), icon: ChartColumn },
                akunItem,
            ];
        case 'guru':
            return [
                { title: 'Scan', href: scan(), icon: ScanLine },
                { title: 'Siswa', href: kelolaSiswa(), icon: Users },
                { title: 'Rekap', href: rekapGuru(), icon: ChartColumn },
                akunItem,
            ];
        case 'admin':
        case 'superadmin':
            return [
                { title: 'Pengguna', href: pengguna(), icon: Users },
                { title: 'Kelas', href: kelas(), icon: Layers },
                { title: 'Mapel', href: mataPelajaran(), icon: BookOpen },
                { title: 'Jadwal', href: jadwal(), icon: CalendarDays },
            ];
        default:
            return [];
    }
}

/**
 * Item yang masuk ke sheet "Lainnya" pada dock mobile.
 */
export function overflowNavItemsForRole(
    peran: Peran | null | undefined,
): NavItem[] {
    switch (peran) {
        case 'admin':
        case 'superadmin':
            return [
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
