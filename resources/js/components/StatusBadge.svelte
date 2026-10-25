<script lang="ts">
    import { cn } from '@/lib/utils';
    import type { StatusAbsensi } from '@/types/absensi';
    import Check from '@lucide/svelte/icons/check';
    import Clock from '@lucide/svelte/icons/clock';
    import FileText from '@lucide/svelte/icons/file-text';
    import HeartPulse from '@lucide/svelte/icons/heart-pulse';
    import X from '@lucide/svelte/icons/x';

    let {
        status,
        class: className = '',
    }: {
        status: StatusAbsensi;
        class?: string;
    } = $props();

    /*
     * Badge status kehadiran — DESIGN.md §2.4: selalu ikon + teks,
     * bukan warna saja. Tinggi 24px, radius-sm, text-xs, font-medium.
     */
    const styles: Record<
        StatusAbsensi,
        { label: string; class: string; icon: typeof Check }
    > = {
        hadir: {
            label: 'Hadir',
            class: 'bg-success-soft text-success',
            icon: Check,
        },
        terlambat: {
            label: 'Terlambat',
            class: 'bg-warning-soft text-warning',
            icon: Clock,
        },
        izin: {
            label: 'Izin',
            class: 'bg-info-soft text-info',
            icon: FileText,
        },
        sakit: {
            label: 'Sakit',
            class: 'bg-sick-soft text-sick',
            icon: HeartPulse,
        },
        alpa: {
            label: 'Alpa',
            class: 'bg-error-soft text-error',
            icon: X,
        },
    };

    const meta = $derived(styles[status]);
</script>

<span
    class={cn(
        'inline-flex h-6 w-fit items-center gap-1 rounded-md border border-black/5 dark:border-white/10 px-2 text-xs font-semibold whitespace-nowrap [&>svg]:size-3.5',
        meta.class,
        className,
    )}
>
    <meta.icon />
    {meta.label}
</span>
