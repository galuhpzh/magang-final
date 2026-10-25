<script module lang="ts">
    import { rekap } from '@/routes/siswa';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Rekap',
                href: rekap(),
            },
        ],
    };
</script>

<script lang="ts">
    import { onDestroy } from 'svelte';
    import { router } from '@inertiajs/svelte';
    import Chart from 'chart.js/auto';
    import CalendarRange from '@lucide/svelte/icons/calendar-range';
    import ChartColumn from '@lucide/svelte/icons/chart-column';
    import Check from '@lucide/svelte/icons/check';
    import Clock from '@lucide/svelte/icons/clock';
    import FileText from '@lucide/svelte/icons/file-text';
    import HeartPulse from '@lucide/svelte/icons/heart-pulse';
    import History from '@lucide/svelte/icons/history';
    import Percent from '@lucide/svelte/icons/percent';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import Heading from '@/components/Heading.svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
    import { Label } from '@/components/ui/label';
    import { Skeleton } from '@/components/ui/skeleton';
    import { rekap as rekapUrl } from '@/routes/siswa';
    import type { StatusAbsensi } from '@/types/absensi';

    type Ringkasan = {
        hadir: number;
        terlambat: number;
        izin: number;
        sakit: number;
        alpa: number;
        total: number;
        persentase_kehadiran: number;
    };

    type PerMapel = {
        mapel_id: number;
        mapel: string;
        kode: string;
        hadir: number;
        terlambat: number;
        izin: number;
        sakit: number;
        alpa: number;
        total: number;
    };

    type Riwayat = {
        tanggal: string;
        tanggal_label: string;
        mapel: string;
        kode: string;
        kelas: string;
        jam_mulai: string;
        jam_selesai: string;
        status: StatusAbsensi;
        keterangan: string | null;
        waktu_scan: string | null;
    };

    type MapelItem = {
        id: number;
        nama: string;
        kode: string;
    };

    let {
        filters,
        mapel,
        ringkasan,
        per_mapel,
        riwayat,
    }: {
        filters: { dari: string; sampai: string; mapel: number | null };
        mapel: MapelItem[];
        ringkasan: Ringkasan;
        per_mapel: PerMapel[];
        riwayat: Riwayat[];
    } = $props();

    // svelte-ignore state_referenced_locally
    let dari = $state(filters.dari);
    // svelte-ignore state_referenced_locally
    let sampai = $state(filters.sampai);
    // svelte-ignore state_referenced_locally
    let mapelTerpilih = $state<string>(filters.mapel === null ? '' : String(filters.mapel));
    let memuat = $state(false);

    let kanvas = $state<HTMLCanvasElement | null>(null);
    let grafik = $state<Chart | null>(null);

    const kartuRingkasan = $derived([
        {
            label: 'Hadir',
            nilai: ringkasan.hadir,
            icon: Check,
            class: 'bg-success-soft text-success',
        },
        {
            label: 'Terlambat',
            nilai: ringkasan.terlambat,
            icon: Clock,
            class: 'bg-warning-soft text-warning',
        },
        {
            label: 'Izin',
            nilai: ringkasan.izin,
            icon: FileText,
            class: 'bg-info-soft text-info',
        },
        {
            label: 'Sakit',
            nilai: ringkasan.sakit,
            icon: HeartPulse,
            class: 'bg-sick-soft text-sick',
        },
        {
            label: 'Alpa',
            nilai: ringkasan.alpa,
            icon: X,
            class: 'bg-error-soft text-error',
        },
        {
            label: 'Kehadiran',
            nilai: `${ringkasan.persentase_kehadiran}%`,
            icon: Percent,
            class: 'bg-accent-soft text-primary',
        },
    ]);

    const warnaStatus = {
        hadir: '#15803d',
        terlambat: '#b45309',
        izin: '#1d4ed8',
        sakit: '#7e22ce',
        alpa: '#b91c1c',
    } as const;

    function terapkanFilter(event: SubmitEvent) {
        event.preventDefault();

        memuat = true;

        router.get(
            rekapUrl({
                query: {
                    dari,
                    sampai,
                    mapel:
                        mapelTerpilih === ''
                            ? undefined
                            : Number(mapelTerpilih),
                },
            }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => {
                    memuat = false;
                },
            },
        );
    }

    function resetFilter() {
        router.get(rekapUrl(), {}, { preserveScroll: true });
    }

    function gambarGrafik() {
        if (!kanvas) {
            return;
        }

        grafik?.destroy();
        grafik = null;

        if (per_mapel.length === 0) {
            return;
        }

        grafik = new Chart(kanvas, {
            type: 'bar',
            data: {
                labels: per_mapel.map((baris) => baris.kode || baris.mapel),
                datasets: (
                    ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'] as const
                ).map((status) => ({
                    label:
                        status.charAt(0).toUpperCase() + status.slice(1),
                    data: per_mapel.map((baris) => baris[status]),
                    backgroundColor: warnaStatus[status],
                    borderRadius: 4,
                    maxBarThickness: 32,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, boxWidth: 8 },
                    },
                    tooltip: {
                        callbacks: {
                            title: (items) =>
                                per_mapel[items[0]?.dataIndex ?? 0]?.mapel ?? '',
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(148, 163, 184, 0.2)' },
                    },
                },
            },
        });
    }

    $effect(() => {
        if (kanvas) {
            gambarGrafik();
        }
    });

    onDestroy(() => {
        grafik?.destroy();
    });
</script>

<AppHead title="Rekap Kehadiran" />

<h1 class="sr-only">Rekap Kehadiran</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title="Rekap Kehadiran"
        description="Ringkasan kehadiran Anda berdasarkan mata pelajaran dan rentang tanggal"
    />

    <Card>
        <CardContent class="pt-6">
            <form
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end"
                onsubmit={terapkanFilter}
                data-test="filter-rekap"
            >
                <div class="grid gap-2">
                    <Label for="filter-dari">Dari tanggal</Label>
                    <input
                        id="filter-dari"
                        type="date"
                        bind:value={dari}
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        data-test="filter-dari"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="filter-sampai">Sampai tanggal</Label>
                    <input
                        id="filter-sampai"
                        type="date"
                        bind:value={sampai}
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        data-test="filter-sampai"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="filter-mapel">Mata pelajaran</Label>
                    <select
                        id="filter-mapel"
                        bind:value={mapelTerpilih}
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        data-test="filter-mapel"
                    >
                        <option value="">Semua mata pelajaran</option>
                        {#each mapel as item (item.id)}
                            <option value={item.id}>{item.nama}</option>
                        {/each}
                    </select>
                </div>

                <div class="flex gap-2">
                    <Button type="submit" disabled={memuat} data-test="terapkan-filter">
                        Terapkan
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={resetFilter}
                        aria-label="Reset filter"
                    >
                        <RotateCcw class="size-4" />
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>

    {#if memuat}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-hidden="true">
            {#each Array(6) as _, index (index)}
                <Skeleton class="h-24 rounded-xl" />
            {/each}
        </div>
        <Skeleton class="h-72 rounded-xl" />
    {:else}
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3" aria-label="Ringkasan kehadiran">
            {#each kartuRingkasan as kartu (kartu.label)}
                <div class="rounded-xl border bg-card p-4">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full {kartu.class}"
                        >
                            <kartu.icon class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm text-muted-foreground">{kartu.label}</p>
                            <p class="text-2xl font-semibold tabular-nums">{kartu.nilai}</p>
                        </div>
                    </div>
                </div>
            {/each}
        </section>

        <Card>
            <CardHeader class="flex-row items-center gap-2">
                <ChartColumn class="size-4 text-muted-foreground" />
                <CardTitle>Kehadiran per Mata Pelajaran</CardTitle>
            </CardHeader>
            <CardContent>
                {#if per_mapel.length === 0}
                    <EmptyState
                        icon={ChartColumn}
                        title="Belum ada data untuk digrafikkan"
                        description="Pilih rentang tanggal atau mata pelajaran lain, atau tunggu sampai absensi tercatat."
                    />
                {:else}
                    <div class="relative h-72 w-full">
                        <canvas bind:this={kanvas} aria-label="Grafik kehadiran per mata pelajaran"></canvas>
                    </div>
                {/if}
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="flex-row items-center gap-2">
                <History class="size-4 text-muted-foreground" />
                <CardTitle>Riwayat Absensi</CardTitle>
            </CardHeader>
            <CardContent>
                {#if riwayat.length === 0}
                    <EmptyState
                        icon={CalendarRange}
                        title="Belum ada riwayat absensi"
                        description="Belum ada absensi pada rentang tanggal yang dipilih."
                    />
                {:else}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-sm" data-test="tabel-riwayat">
                            <thead class="border-b text-left">
                                <tr class="text-muted-foreground">
                                    <th class="py-2 pr-4 font-medium">Tanggal</th>
                                    <th class="py-2 pr-4 font-medium">Mata Pelajaran</th>
                                    <th class="py-2 pr-4 font-medium">Kelas</th>
                                    <th class="py-2 pr-4 font-medium">Status</th>
                                    <th class="py-2 pr-4 font-medium">Jam Scan</th>
                                    <th class="py-2 font-medium">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                {#each riwayat as baris (baris.tanggal + '-' + baris.kode + '-' + baris.jam_mulai)}
                                    <tr>
                                        <td class="py-3 pr-4 whitespace-nowrap">{baris.tanggal_label}</td>
                                        <td class="py-3 pr-4">
                                            <span class="font-medium">{baris.mapel}</span>
                                            <span class="block text-xs text-muted-foreground">
                                                {baris.jam_mulai}–{baris.jam_selesai}
                                            </span>
                                        </td>
                                        <td class="py-3 pr-4">{baris.kelas}</td>
                                        <td class="py-3 pr-4"><StatusBadge status={baris.status} /></td>
                                        <td class="py-3 pr-4 tabular-nums">{baris.waktu_scan ?? '—'}</td>
                                        <td class="py-3 text-muted-foreground">{baris.keterangan ?? '—'}</td>
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>

                    <div class="grid gap-3 md:hidden" data-test="kartu-riwayat">
                        {#each riwayat as baris (baris.tanggal + '-' + baris.kode + '-' + baris.jam_mulai)}
                            <article class="rounded-lg border bg-surface p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-medium">{baris.mapel}</p>
                                        <p class="text-xs text-muted-foreground">
                                            {baris.tanggal_label} · {baris.kelas}
                                        </p>
                                    </div>
                                    <StatusBadge status={baris.status} />
                                </div>
                                <div class="mt-3 flex items-center gap-4 text-xs text-muted-foreground">
                                    <span>{baris.jam_mulai}–{baris.jam_selesai}</span>
                                    <span>Scan: {baris.waktu_scan ?? '—'}</span>
                                </div>
                                {#if baris.keterangan}
                                    <p class="mt-2 text-sm text-muted-foreground">{baris.keterangan}</p>
                                {/if}
                            </article>
                        {/each}
                    </div>
                {/if}
            </CardContent>
        </Card>
    {/if}
</div>
