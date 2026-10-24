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
    import { Form, router } from '@inertiajs/svelte';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import Heading from '@/components/Heading.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import JadwalController from '@/actions/App/Http/Controllers/Admin/JadwalController';
    import { jadwal as jadwalUrl } from '@/routes/admin';

    type Slot = {
        id: number;
        hari: string;
        jam_mulai: string;
        jam_selesai: string;
        mapel: { id: number; kode: string; nama: string };
        guru: { id: number; name: string };
    };

    type Guru = { id: number; name: string; is_active: boolean; mapel_ids: number[] };

    let {
        filters,
        kelas,
        jadwal,
        pilihan,
    }: {
        filters: { kelas: number | null };
        kelas: { id: number; nama: string }[];
        jadwal: Slot[];
        pilihan: {
            mapel: { id: number; kode: string; nama: string }[];
            guru: Guru[];
        };
    } = $props();

    const hari = [
        { value: 'senin', label: 'Senin' },
        { value: 'selasa', label: 'Selasa' },
        { value: 'rabu', label: 'Rabu' },
        { value: 'kamis', label: 'Kamis' },
        { value: 'jumat', label: 'Jumat' },
        { value: 'sabtu', label: 'Sabtu' },
    ] as const;

    let dialogTambah = $state(false);
    let editing = $state<Slot | null>(null);
    let hapus = $state<Slot | null>(null);
    let form = $state({
        kelas_id: '',
        mapel_id: '',
        guru_id: '',
        hari: 'senin',
        jam_mulai: '',
        jam_selesai: '',
    });

    let jamBaris = $derived([...new Set(jadwal.map((slot) => slot.jam_mulai))].sort());

    let guruTersedia = $derived(
        form.mapel_id === ''
            ? []
            : pilihan.guru.filter((guru) => guru.mapel_ids.includes(Number(form.mapel_id))),
    );

    $effect.pre(() => {
        if (
            form.mapel_id !== '' &&
            form.guru_id !== '' &&
            !guruTersedia.some((guru) => guru.id === Number(form.guru_id))
        ) {
            form.guru_id = '';
        }
    });

    function jamSingkat(waktu: string): string {
        return waktu.slice(0, 5);
    }

    function slotDi(hariValue: string, jamMulai: string): Slot | undefined {
        return jadwal.find((slot) => slot.hari === hariValue && slot.jam_mulai === jamMulai);
    }

    function pilihKelas(event: Event) {
        const value = (event.currentTarget as HTMLSelectElement).value;
        router.get(
            jadwalUrl({ query: { kelas: value } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function bukaTambah(hariValue: string = 'senin', jamMulai: string = '') {
        form = {
            kelas_id: String(filters.kelas ?? kelas[0]?.id ?? ''),
            mapel_id: '',
            guru_id: '',
            hari: hariValue,
            jam_mulai: jamSingkat(jamMulai),
            jam_selesai: '',
        };
        dialogTambah = true;
    }

    function bukaEdit(slot: Slot) {
        form = {
            kelas_id: String(filters.kelas ?? ''),
            mapel_id: String(slot.mapel.id),
            guru_id: String(slot.guru.id),
            hari: slot.hari,
            jam_mulai: jamSingkat(slot.jam_mulai),
            jam_selesai: jamSingkat(slot.jam_selesai),
        };
        editing = slot;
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
        <Button type="button" class="w-full sm:w-auto" onclick={() => bukaTambah()}>
            <Plus class="size-4" />
            Tambah Jadwal
        </Button>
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
            description="Klik kotak kosong pada grid atau tombol Tambah Jadwal untuk mengisi jadwal kelas ini"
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
                                <td class="border-l px-2 py-2 align-top">
                                    {#if slot}
                                        <button
                                            type="button"
                                            class="w-full cursor-pointer text-left"
                                            onclick={() => bukaEdit(slot)}
                                            data-test="sel-jadwal"
                                        >
                                            <div
                                                class="space-y-0.5 rounded-md border border-primary/20 bg-accent-soft p-2 transition-colors hover:border-primary/50"
                                            >
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-xs font-semibold text-primary">
                                                        {slot.mapel.kode}
                                                    </span>
                                                    <span
                                                        class="font-mono text-[10px] text-muted-foreground"
                                                    >
                                                        {jamSingkat(slot.jam_mulai)}–{jamSingkat(slot.jam_selesai)}
                                                    </span>
                                                </div>
                                                <p class="text-xs leading-snug">{slot.mapel.nama}</p>
                                                <p class="text-[11px] text-muted-foreground">
                                                    {slot.guru.name}
                                                </p>
                                            </div>
                                        </button>
                                    {:else}
                                        <button
                                            type="button"
                                            class="flex min-h-16 w-full cursor-pointer items-center justify-center rounded-md border border-dashed text-muted-foreground transition-colors hover:bg-surface hover:text-primary"
                                            onclick={() => bukaTambah(hariItem.value, jam)}
                                            data-test="tambah-slot"
                                            aria-label="Tambah jadwal {hariItem.label} {jamSingkat(jam)}"
                                        >
                                            <Plus class="size-4" />
                                        </button>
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

<Dialog bind:open={dialogTambah}>
    <DialogContent>
        <Form
            {...JadwalController.store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => (dialogTambah = false)}
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>Tambah Jadwal</DialogTitle>
                <DialogDescription>
                    Isi kelas, mata pelajaran, guru, hari, dan jam slot jadwal
                </DialogDescription>
                <div class="grid gap-2">
                    <Label for="jadwal-kelas">Kelas</Label>
                    <select
                        id="jadwal-kelas"
                        name="kelas_id"
                        data-test="input-kelas"
                        class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        bind:value={form.kelas_id}
                    >
                        {#each kelas as kelasItem (kelasItem.id)}
                            <option value={String(kelasItem.id)}>{kelasItem.nama}</option>
                        {/each}
                    </select>
                    <InputError message={errors.kelas_id} />
                </div>
                <div class="grid gap-2">
                    <Label for="jadwal-mapel">Mata pelajaran</Label>
                    <select
                        id="jadwal-mapel"
                        name="mapel_id"
                        data-test="input-mapel"
                        class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        bind:value={form.mapel_id}
                    >
                        <option value="">— Pilih mata pelajaran —</option>
                        {#each pilihan.mapel as mapelItem (mapelItem.id)}
                            <option value={String(mapelItem.id)}>
                                {mapelItem.kode} — {mapelItem.nama}
                            </option>
                        {/each}
                    </select>
                    <InputError message={errors.mapel_id} />
                </div>
                <div class="grid gap-2">
                    <Label for="jadwal-guru">Guru pengampu</Label>
                    <select
                        id="jadwal-guru"
                        name="guru_id"
                        data-test="input-guru"
                        class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:opacity-50"
                        bind:value={form.guru_id}
                        disabled={form.mapel_id === ''}
                    >
                        <option value="">
                            {form.mapel_id === ''
                                ? '— Pilih mata pelajaran dulu —'
                                : guruTersedia.length === 0
                                    ? '— Tidak ada pengampu untuk mapel ini —'
                                    : '— Pilih guru —'}
                        </option>
                        {#each guruTersedia as guru (guru.id)}
                            <option value={String(guru.id)}>
                                {guru.name}{guru.is_active ? '' : ' (nonaktif)'}
                            </option>
                        {/each}
                    </select>
                    <InputError message={errors.guru_id} />
                </div>
                <div class="grid gap-2">
                    <Label for="jadwal-hari">Hari</Label>
                    <select
                        id="jadwal-hari"
                        name="hari"
                        class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        bind:value={form.hari}
                    >
                        {#each hari as hariItem (hariItem.value)}
                            <option value={hariItem.value}>{hariItem.label}</option>
                        {/each}
                    </select>
                    <InputError message={errors.hari} />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="jadwal-mulai">Jam mulai</Label>
                        <Input
                            id="jadwal-mulai"
                            type="time"
                            name="jam_mulai"
                            data-test="input-jam-mulai"
                            bind:value={form.jam_mulai}
                            required
                        />
                        <InputError message={errors.jam_mulai} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="jadwal-selesai">Jam selesai</Label>
                        <Input
                            id="jadwal-selesai"
                            type="time"
                            name="jam_selesai"
                            data-test="input-jam-selesai"
                            bind:value={form.jam_selesai}
                            required
                        />
                        <InputError message={errors.jam_selesai} />
                    </div>
                </div>
                <InputError message={errors.bentrok} />
                <DialogFooter>
                    <Button type="button" variant="outline" onclick={() => (dialogTambah = false)}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={processing} data-test="simpan-jadwal">
                        Simpan
                    </Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>

{#if editing}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                editing = null;
            }
        }}
    >
        <DialogContent>
            {@const item = editing}
            <Form
                {...JadwalController.update.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editing = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Edit slot jadwal</DialogTitle>
                    <DialogDescription>
                        Perbarui informasi slot jadwal {item.mapel.nama}
                    </DialogDescription>
                    <div class="grid gap-2">
                        <Label for="edit-jadwal-mapel">Mata pelajaran</Label>
                        <select
                            id="edit-jadwal-mapel"
                            name="mapel_id"
                            class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                            bind:value={form.mapel_id}
                        >
                            {#each pilihan.mapel as mapelItem (mapelItem.id)}
                                <option value={String(mapelItem.id)}>
                                    {mapelItem.kode} — {mapelItem.nama}
                                </option>
                            {/each}
                        </select>
                        <InputError message={errors.mapel_id} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-jadwal-guru">Guru pengampu</Label>
                        <select
                            id="edit-jadwal-guru"
                            name="guru_id"
                            class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                            bind:value={form.guru_id}
                        >
                            {#each guruTersedia as guru (guru.id)}
                                <option value={String(guru.id)}>
                                    {guru.name}{guru.is_active ? '' : ' (nonaktif)'}
                                </option>
                            {/each}
                        </select>
                        <InputError message={errors.guru_id} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-jadwal-hari">Hari</Label>
                        <select
                            id="edit-jadwal-hari"
                            name="hari"
                            class="border-input flex h-9 w-full items-center rounded-md border bg-transparent px-3 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                            bind:value={form.hari}
                        >
                            {#each hari as hariItem (hariItem.value)}
                                <option value={hariItem.value}>{hariItem.label}</option>
                            {/each}
                        </select>
                        <InputError message={errors.hari} />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="edit-jadwal-mulai">Jam mulai</Label>
                            <Input
                                id="edit-jadwal-mulai"
                                type="time"
                                name="jam_mulai"
                                bind:value={form.jam_mulai}
                                required
                            />
                            <InputError message={errors.jam_mulai} />
                        </div>
                        <div class="grid gap-2">
                            <Label for="edit-jadwal-selesai">Jam selesai</Label>
                            <Input
                                id="edit-jadwal-selesai"
                                type="time"
                                name="jam_selesai"
                                bind:value={form.jam_selesai}
                                required
                            />
                            <InputError message={errors.jam_selesai} />
                        </div>
                    </div>
                    <InputError message={errors.bentrok} />
                    <DialogFooter class="flex-col gap-2 sm:flex-row">
                        <Button
                            type="button"
                            variant="ghost"
                            class="text-destructive hover:text-destructive sm:mr-auto"
                            onclick={() => {
                                hapus = item;
                                editing = null;
                            }}
                        >
                            <Trash2 class="size-4" />
                            Hapus slot
                        </Button>
                        <Button type="button" variant="outline" onclick={() => (editing = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>Simpan</Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

{#if hapus}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                hapus = null;
            }
        }}
    >
        <DialogContent>
            {@const item = hapus}
            <Form
                {...JadwalController.destroy.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (hapus = null)}
            >
                {#snippet children({ processing })}
                    <DialogTitle>Hapus slot jadwal</DialogTitle>
                    <DialogDescription>
                        Slot {item.mapel.nama} ({item.guru.name}) pada hari
                        {item.hari} pukul {jamSingkat(item.jam_mulai)}–{jamSingkat(item.jam_selesai)} akan
                        dihapus permanen.
                    </DialogDescription>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (hapus = null)}>
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                            data-test="konfirmasi-hapus"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
