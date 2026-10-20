<script module lang="ts">
    import { jadwal as jadwalRoute } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Jadwal',
                href: jadwalRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import Heading from '@/components/Heading.svelte';
    import { Label } from '@/components/ui/label';
    import { jadwal as jadwalUrl } from '@/routes/admin';

    type Slot = {
        id: number;
        hari: string;
        jam_mulai: string;
        jam_selesai: string;
        mapel: { id: number; kode: string; nama: string };
        guru: { id: number; name: string };
    };

    let {
        filters,
        kelas,
        jadwal,
    }: {
        filters: { kelas: number | null };
        kelas: { id: number; nama: string }[];
        jadwal: Slot[];
    } = $props();

    const hari = [
        { value: 'senin', label: 'Senin' },
        { value: 'selasa', label: 'Selasa' },
        { value: 'rabu', label: 'Rabu' },
        { value: 'kamis', label: 'Kamis' },
        { value: 'jumat', label: 'Jumat' },
        { value: 'sabtu', label: 'Sabtu' },
    ] as const;

    let jamBaris = $derived(
        [...new Set(jadwal.map((slot) => slot.jam_mulai))].sort(),
    );

    function jamSingkat(waktu: string): string {
        return waktu.slice(0, 5);
    }

    function slotDi(hariValue: string, jamMulai: string): Slot | undefined {
        return jadwal.find(
            (slot) => slot.hari === hariValue && slot.jam_mulai === jamMulai,
        );
    }

    function pilihKelas(event: Event) {
        const value = (event.currentTarget as HTMLSelectElement).value;
        router.get(
            jadwalUrl({ query: { kelas: value } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }
</script>

<AppHead title="Jadwal Pelajaran" />

<h1 class="sr-only">Jadwal Pelajaran</h1>

<div class="space-y-4">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <Heading
            variant="small"
            title="Jadwal Pelajaran"
            description="Grid jadwal mingguan per kelas (hari × jam)"
        />
    </div>

    <div class="grid w-full gap-2 sm:max-w-xs">
        <Label for="pilih-kelas-jadwal">Kelas</Label>
        <select
            id="pilih-kelas-jadwal"
            data-test="pilih-kelas-jadwal"
            class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50"
            value={filters.kelas ?? ''}
            onchange={pilihKelas}
        >
            {#each kelas as kelasItem (kelasItem.id)}
                <option value={kelasItem.id}>{kelasItem.nama}</option>
            {/each}
        </select>
    </div>

    {#if jadwal.length === 0}
        <EmptyState
            icon={CalendarDays}
            title="Belum ada jadwal"
            description="Tabel akan terisi setelah slot jadwal untuk kelas ini ditambahkan"
        />
    {:else}
        <div class="overflow-x-auto rounded-lg border bg-card">
            <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                <thead class="border-b bg-surface text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="w-28 px-3 py-3 font-medium">Jam</th>
                        {#each hari as hariItem (hariItem.value)}
                            <th class="px-3 py-3 font-medium">{hariItem.label}</th>
                        {/each}
                    </tr>
                </thead>
                <tbody class="divide-y">
                    {#each jamBaris as jam (jam)}
                        <tr>
                            <th
                                class="px-3 py-2 font-mono text-xs font-medium whitespace-nowrap text-muted-foreground"
                            >
                                {jamSingkat(jam)}
                            </th>
                            {#each hari as hariItem (hariItem.value)}
                                {@const slot = slotDi(hariItem.value, jam)}
                                <td class="border-l border-t/0 px-2 py-2 align-top">
                                    {#if slot}
                                        <div
                                            class="space-y-0.5 rounded-md border border-primary/20 bg-accent-soft p-2"
                                            data-test="sel-jadwal"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-semibold text-primary">
                                                    {slot.mapel.kode}
                                                </span>
                                                <span class="font-mono text-[10px] text-muted-foreground">
                                                    {jamSingkat(slot.jam_mulai)}–{jamSingkat(slot.jam_selesai)}
                                                </span>
                                            </div>
                                            <p class="text-xs leading-snug">
                                                {slot.mapel.nama}
                                            </p>
                                            <p class="text-[11px] text-muted-foreground">
                                                {slot.guru.name}
                                            </p>
                                        </div>
                                    {/if}
                                </td>
                            {/each}
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>
    {/if}
</div>
