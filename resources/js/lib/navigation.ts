import LayoutGrid from '@lucide/svelte/icons/layout-grid';
import { dashboard } from '@/routes';
import type { NavItem, Peran } from '@/types';

/**
 * Menu navigasi utama (sidebar desktop + dock mobile) per role — DESIGN.md §2.5.
 *
 * Phase 0b baru memiliki halaman Dashboard, jadi semua role sama.
 * Fase berikutnya menambah item di sini sesuai cakupan role:
 * siswa → Absen, Riwayat; guru → Scan, Rekap; wali kelas → Rekap kelas;
 * admin/superadmin → Data Master, Jadwal, Pengguna, Laporan.
 */
export function navItemsForRole(peran: Peran | null | undefined): NavItem[] {
    const dashboardItem: NavItem = {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    };

    switch (peran) {
        case 'siswa':
        case 'guru':
        case 'wali_kelas':
        case 'admin':
        case 'superadmin':
        default:
            return [dashboardItem];
    }
}
