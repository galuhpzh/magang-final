<script module lang="ts">
    import { rekap } from '@/routes/guru';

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
    import { router } from '@inertiajs/svelte';
    import ChartColumn from '@lucide/svelte/icons/chart-column';
    import ClipboardList from '@lucide/svelte/icons/clipboard-list';
    import Percent from '@lucide/svelte/icons/percent';
    import RotateCcw from '@lucide/svelte/icons/rotate-ccw';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import SectionCard from '@/components/SectionCard.svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Skeleton } from '@/components/ui/skeleton';
    import { rekap as rekapUrl } from '@/routes/guru';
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

    type Kolom = {
        kunci: string;
        tanggal: string;
        tanggal_label: string;
        mapel: string;
        kelas: string;
        jam_mulai: string;
        jam_selesai: string;
    };

    type Sel = {
        status: StatusAbsensi;
        keterangan: string | null;
        waktu_scan: string | null;
    };

    type Baris = {
        id: number;
        nama: string;
        nis: string | null;
        sel: Record<string, Sel>;
    };

    let {
        tab,
        is_wali_kelas,
        filters,
        ringkasan,
        opsi,
        kolom,
        baris,
    }: {
        tab: 'mapel' | 'kelas';
        is_wali_kelas: boolean;
        filters: {
            dari: string;
            sampai: string;
            kelas: number | null;
            mapel: number | null;
        };
        ringkasan: Ringkasan;
        opsi: {
            kelas: { id: number; nama: string }[];
            mapel: { id: number; nama: string }[];
        };
        kolom: Kolom[];
        baris: Baris[];
    } = $props();

    // svelte-ignore state_referenced_locally
    let tabAktif = $state<'mapel' | 'kelas'>(tab);
    // svelte-ignore state_referenced_locally
    let dari = $state(filters.dari);
    // svelte-ignore state_referenced_locally
    let sampai = $state(filters.sampai);
    // svelte-ignore state_referenced_locally
    let kelasTerpilih = $state<string>(
        filters.kelas === null ? '' : String(filters.kelas),
    );
    // svelte-ignore state_referenced_locally
    let mapelTerpilih = $state<string>(
        filters.mapel === null ? '' : String(filters.mapel),
    );
    let memuat = $state(false);

    const infoTab = [
        {
            value: 'mapel' as const,
            label: 'Mata Pelajaran Saya',
            description: 'Rekap jadwal yang Anda ampu lintas kelas',
        },
        {
            value: 'kelas' as const,
            label: 'Rekap Kelas Saya',
            description: 'Seluruh mata pelajaran di kelas yang Anda walikan',
        },
    ];

    function muat(extra: Record<string, unknown> = {}) {
        memuat = true;

        router.get(
            rekapUrl({
                query: {
                    tab: tabAktif,
                    dari,
                    sampai,
                    kelas:
                        kelasTerpilih === ''
                            ? undefined
                            : Number(kelasTerpilih),
                    mapel:
                        mapelTerpilih === ''
                            ? undefined
                            : Number(mapelTerpilih),
                    ...extra,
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

    function gantiTab(nilai: 'mapel' | 'kelas') {
        tabAktif = nilai;
        kelasTerpilih = '';
        mapelTerpilih = '';
        muat();
    }

    function terapkanFilter(event: SubmitEvent) {
        event.preventDefault();
        muat();
    }

    function resetFilter() {
        kelasTerpilih = '';
        mapelTerpilih = '';
        memuat = true;

        router.get(
            rekapUrl({ query: { tab: tabAktif } }),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    memuat = false;
                },
            },
        );
    }
</script>

<AppHead title="Rekap Kehadiran" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Kehadiran"
        title="Rekap Kehadiran"
        description="Pantau kehadiran siswa pada mata pelajaran yang Anda ampu atau kelas yang Anda walikan."
        icon={ChartColumn}
    />

    {#if is_wali_kelas}
        <div
            class="flex flex-wrap gap-1.5 rounded-2xl border border-border/80 bg-surface-2 p-1.5"
            role="tablist"
            aria-label="Jenis rekap"
        >
            {#each infoTab as item (item.value)}
                <button
                    type="button"
                    role="tab"
                    aria-selected={tabAktif === item.value}
                    class={tabAktif === item.value
                        ? 'flex-1 rounded-lg bg-card px-4 py-2 text-sm font-medium shadow-sm'
                        : 'flex-1 rounded-lg px-4 py-2 text-sm font-medium text-muted-foreground hover:text-foreground'}
                    onclick={() => gantiTab(item.value)}
                    data-test="tab-{item.value}"
                >
                    {item.label}
                </button>
            {/each}
        </div>
    {/if}

    <SectionCard
        title="Filter periode"
        description="Pilih rentang tanggal, kelas, dan mata pelajaran."
    >
            <form
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto] lg:items-end"
                onsubmit={terapkanFilter}
                data-test="filter-rekap-guru"
            >
                <div class="grid gap-2">
                    <Label for="filter-dari">Dari tanggal</Label>
                    <input
                        id="filter-dari"
                        type="date"
                        bind:value={dari}
                        class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                        data-test="filter-dari"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="filter-sampai">Sampai tanggal</Label>
                    <input
                        id="filter-sampai"
                        type="date"
                        bind:value={sampai}
                        class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                        data-test="filter-sampai"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="filter-kelas">Kelas</Label>
                    <select
                        id="filter-kelas"
                        bind:value={kelasTerpilih}
                        class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                        data-test="filter-kelas"
                    >
                        <option value="">Semua kelas</option>
                        {#each opsi.kelas as item (item.id)}
                            <option value={item.id}>{item.nama}</option>
                        {/each}
                    </select>
                </div>

                <div class="grid gap-2">
                    <Label for="filter-mapel">Mata pelajaran</Label>
                    <select
                        id="filter-mapel"
                        bind:value={mapelTerpilih}
                        class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                        data-test="filter-mapel"
                    >
                        <option value="">Semua mata pelajaran</option>
                        {#each opsi.mapel as item (item.id)}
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
    </SectionCard>

    {#if memuat}
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-hidden="true">
            {#each Array(4) as _, index (index)}
                <Skeleton class="h-20 rounded-xl" />
            {/each}
        </div>
        <Skeleton class="h-80 rounded-xl" />
    {:else}
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan rekap">
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-primary"
                    >
                        <ClipboardList class="size-5" />
                    </span>
                    <div>
                        <p class="text-sm text-muted-foreground">Catatan Absensi</p>
                        <p class="text-2xl font-semibold tabular-nums">{ringkasan.total}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-primary"
                    >
                        <Users class="size-5" />
                    </span>
                    <div>
                        <p class="text-sm text-muted-foreground">Siswa</p>
                        <p class="text-2xl font-semibold tabular-nums">{baris.length}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent-soft text-primary"
                    >
                        <ChartColumn class="size-5" />
                    </span>
                    <div>
                        <p class="text-sm text-muted-foreground">Pertemuan</p>
                        <p class="text-2xl font-semibold tabular-nums">{kolom.length}</p>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-border/80 bg-card p-4 shadow-card">
                <div class="flex items-center gap-3">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-success-soft text-success"
                    >
                        <Percent class="size-5" />
                    </span>
                    <div>
                        <p class="text-sm text-muted-foreground">Kehadiran</p>
                        <p class="text-2xl font-semibold tabular-nums">
                            {ringkasan.persentase_kehadiran}%
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <SectionCard
            title="Matriks Kehadiran"
            description="Status setiap siswa pada pertemuan yang tercatat."
        >
                {#if kolom.length === 0}
                    <EmptyState
                        icon={ChartColumn}
                        title="Belum ada pertemuan pada rentang ini"
                        description="Absensi akan muncul setelah guru mencatat kehadiran siswa. Coba ubah rentang tanggal atau filter."
                    />
                {:else if baris.length === 0}
                    <EmptyState
                        icon={Users}
                        title="Belum ada siswa"
                        description="Kelas pada filter ini belum memiliki anggota siswa."
                    />
                {:else}
                    <div class="hidden overflow-x-auto rounded-xl border border-border/80 md:block">
                        <table class="w-full text-sm" data-test="matriks-rekap">
                            <thead class="border-b bg-surface-2/70 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th
                                        class="sticky left-0 z-10 min-w-56 bg-surface-2 px-4 py-3 font-medium"
                                    >
                                        Siswa
                                    </th>
                                    {#each kolom as item (item.kunci)}
                                        <th class="min-w-28 px-3 py-3 font-medium">
                                            <span class="block whitespace-nowrap">{item.tanggal_label}</span>
                                            <span class="block text-xs font-normal text-muted-foreground">
                                                {item.mapel}
                                            </span>
                                            <span class="block text-xs font-normal text-muted-foreground">
                                                {item.jam_mulai}–{item.jam_selesai}
                                            </span>
                                        </th>
                                    {/each}
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                {#each baris as siswa (siswa.id)}
                                    <tr data-test="baris-siswa">
                                        <td class="sticky left-0 z-10 bg-card px-4 py-3">
                                            <p class="font-medium">{siswa.nama}</p>
                                            <p class="font-mono text-xs text-muted-foreground">
                                                {siswa.nis ?? '—'}
                                            </p>
                                        </td>
                                        {#each kolom as item (item.kunci)}
                                            <td class="px-3 py-3">
                                                {#if siswa.sel[item.kunci]}
                                                    <StatusBadge status={siswa.sel[item.kunci].status} />
                                                {:else}
                                                    <span class="text-muted-foreground">—</span>
                                                {/if}
                                            </td>
                                        {/each}
                                    </tr>
                                {/each}
                            </tbody>
                        </table>
                    </div>

                    <div class="grid gap-3 md:hidden" data-test="kartu-rekap">
                        {#each baris as siswa (siswa.id)}
                            <article class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm">
                                <div class="min-w-0">
                                    <p class="font-medium">{siswa.nama}</p>
                                    <p class="font-mono text-xs text-muted-foreground">
                                        {siswa.nis ?? '—'}
                                    </p>
                                </div>

                                <ul class="mt-3 divide-y border-t">
                                    {#each kolom as item (item.kunci)}
                                        <li class="flex items-center justify-between gap-3 py-2">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm">{item.mapel}</p>
                                                <p class="text-xs text-muted-foreground">
                                                    {item.tanggal_label} · {item.jam_mulai}–{item.jam_selesai}
                                                </p>
                                            </div>
                                            {#if siswa.sel[item.kunci]}
                                                <StatusBadge status={siswa.sel[item.kunci].status} />
                                            {:else}
                                                <span class="text-xs text-muted-foreground">—</span>
                                            {/if}
                                        </li>
                                    {/each}
                                </ul>
                            </article>
                        {/each}
                    </div>
                {/if}
        </SectionCard>
    {/if}
</div>
