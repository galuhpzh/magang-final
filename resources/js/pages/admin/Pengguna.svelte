<script module lang="ts">
    import { pengguna as penggunaRoute } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Pengguna',
                href: penggunaRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Check from '@lucide/svelte/icons/check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import School from '@lucide/svelte/icons/school';
    import Search from '@lucide/svelte/icons/search';
    import UserRound from '@lucide/svelte/icons/user-round';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { pengguna as penggunaUrl } from '@/routes/admin';

    type Pengguna = {
        id: number;
        name: string;
        nis: string | null;
        nip: string | null;
        is_active: boolean;
        is_wali_kelas: boolean;
        kelas: string | null;
        mapel_diampu: string[];
    };

    type HalamanPengguna = {
        data: Pengguna[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };

    let {
        tab,
        filters,
        pengguna,
    }: {
        tab: 'siswa' | 'guru';
        filters: { q: string; status: string };
        pengguna: HalamanPengguna;
    } = $props();

    let q = $state('');
    let status = $state('semua');

    $effect.pre(() => {
        q = filters.q;
        status = filters.status;
    });

    function kunjungi(parameter: Record<string, string | number>) {
        router.get(
            penggunaUrl({ query: { tab, q, status, ...parameter } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function terapkanFilter(event: SubmitEvent) {
        event.preventDefault();
        kunjungi({ page: 1 });
    }

    function gantiTab(target: 'siswa' | 'guru') {
        router.get(
            penggunaUrl({ query: { tab: target, q, status } }),
            {},
            { preserveScroll: true },
        );
    }
</script>

<AppHead title="Pengguna" />

<h1 class="sr-only">Pengguna</h1>

<div class="space-y-4">
    <Heading
        variant="small"
        title="Data Pengguna"
        description={tab === 'siswa'
            ? 'Daftar siswa beserta kelas dan status aktif'
            : 'Daftar guru beserta mata pelajaran yang diampu'}
    />

    <div
        class="inline-flex w-full gap-1 rounded-lg border bg-card p-1 sm:w-auto"
        role="tablist"
        aria-label="Tab pengguna"
    >
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'siswa'}
            class="inline-flex flex-1 items-center justify-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition-colors sm:flex-none {tab ===
            'siswa'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('siswa')}
            data-test="tab-siswa"
        >
            <GraduationCap class="size-4" />
            Siswa
        </button>
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'guru'}
            class="inline-flex flex-1 items-center justify-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium transition-colors sm:flex-none {tab ===
            'guru'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('guru')}
            data-test="tab-guru"
        >
            <School class="size-4" />
            Guru
        </button>
    </div>

    <form class="flex flex-col gap-2 sm:flex-row sm:items-center" onsubmit={terapkanFilter}>
        <div class="relative flex-1">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                type="search"
                name="q"
                bind:value={q}
                placeholder={tab === 'siswa'
                    ? 'Cari nama atau NIS…'
                    : 'Cari nama atau NIP…'}
                class="pl-9"
                data-test="input-cari-pengguna"
            />
        </div>
        <select
            name="status"
            bind:value={status}
            onchange={() => kunjungi({ page: 1 })}
            class="h-9 rounded-md border border-input bg-card px-3 text-sm"
            data-test="filter-status"
        >
            <option value="semua">Semua status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
        </select>
        <Button type="submit" variant="outline" class="sm:w-auto">Cari</Button>
    </form>

    {#if pengguna.data.length === 0}
        <EmptyState
            icon={UserRound}
            title={q !== '' ? 'Tidak ada pengguna yang cocok' : 'Belum ada pengguna'}
            description={q !== ''
                ? 'Coba kata kunci lain atau ubah filter status'
                : tab === 'siswa'
                    ? 'Siswa akan tampil di sini setelah ditambahkan'
                    : 'Guru akan tampil di sini setelah ditambahkan'}
        />
    {:else}
        <div class="hidden overflow-hidden rounded-lg border bg-card md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-surface text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama</th>
                        <th class="px-4 py-3 font-medium">{tab === 'siswa' ? 'NIS' : 'NIP'}</th>
                        <th class="px-4 py-3 font-medium">
                            {tab === 'siswa' ? 'Kelas' : 'Mapel diampu'}
                        </th>
                        <th class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    {#each pengguna.data as penggunaItem (penggunaItem.id)}
                        <tr data-test="baris-pengguna">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium">{penggunaItem.name}</span>
                                    {#if penggunaItem.is_wali_kelas}
                                        <span
                                            class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                                        >
                                            <School />
                                            Wali Kelas
                                        </span>
                                    {/if}
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {penggunaItem.nis ?? penggunaItem.nip}
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {tab === 'siswa'
                                    ? (penggunaItem.kelas ?? '—')
                                    : (penggunaItem.mapel_diampu.join(', ') || '—')}
                            </td>
                            <td class="px-4 py-3">
                                {#if penggunaItem.is_active}
                                    <span
                                        class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-success-soft px-2 text-xs font-medium whitespace-nowrap text-success [&>svg]:size-3"
                                    >
                                        <Check />
                                        Aktif
                                    </span>
                                {:else}
                                    <span
                                        class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-error-soft px-2 text-xs font-medium whitespace-nowrap text-error [&>svg]:size-3"
                                    >
                                        <X />
                                        Nonaktif
                                    </span>
                                {/if}
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            {#each pengguna.data as penggunaItem (penggunaItem.id)}
                <div
                    class="space-y-2 rounded-lg border bg-card p-3"
                    data-test="kartu-pengguna"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{penggunaItem.name}</span>
                            {#if penggunaItem.is_wali_kelas}
                                <span
                                    class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                                >
                                    <School />
                                    Wali Kelas
                                </span>
                            {/if}
                        </div>
                        {#if penggunaItem.is_active}
                            <span
                                class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-success-soft px-2 text-xs font-medium whitespace-nowrap text-success [&>svg]:size-3"
                            >
                                <Check />
                                Aktif
                            </span>
                        {:else}
                            <span
                                class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-error-soft px-2 text-xs font-medium whitespace-nowrap text-error [&>svg]:size-3"
                            >
                                <X />
                                Nonaktif
                            </span>
                        {/if}
                    </div>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                        <dt class="text-muted-foreground">
                            {tab === 'siswa' ? 'NIS' : 'NIP'}
                        </dt>
                        <dd class="font-mono text-xs">
                            {penggunaItem.nis ?? penggunaItem.nip}
                        </dd>
                        <dt class="text-muted-foreground">
                            {tab === 'siswa' ? 'Kelas' : 'Mapel'}
                        </dt>
                        <dd>
                            {tab === 'siswa'
                                ? (penggunaItem.kelas ?? '—')
                                : (penggunaItem.mapel_diampu.join(', ') || '—')}
                        </dd>
                    </dl>
                </div>
            {/each}
        </div>

        {#if pengguna.last_page > 1}
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-muted-foreground">
                    Menampilkan {pengguna.from}–{pengguna.to} dari {pengguna.total}
                </p>
                <div class="flex gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={pengguna.current_page <= 1}
                        onclick={() => kunjungi({ page: pengguna.current_page - 1 })}
                    >
                        Sebelumnya
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        disabled={pengguna.current_page >= pengguna.last_page}
                        onclick={() => kunjungi({ page: pengguna.current_page + 1 })}
                    >
                        Berikutnya
                    </Button>
                </div>
            </div>
        {/if}
    {/if}
</div>
