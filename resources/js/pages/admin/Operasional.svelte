<script module lang="ts">
    import { operasional as operasionalRoute } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operasional',
                href: operasionalRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import CalendarOff from '@lucide/svelte/icons/calendar-off';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Undo2 from '@lucide/svelte/icons/undo-2';
    import Cog from '@lucide/svelte/icons/cog';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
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
    import OperasionalController from '@/actions/App/Http/Controllers/Admin/OperasionalController';
    import { operasional as operasionalUrl } from '@/routes/admin';

    type KelasItem = {
        id: number;
        nama: string;
        jam_masuk_default: string | null;
        jam_pulang_default: string | null;
    };

    type JamHarianItem = {
        hari: string;
        label: string;
        jam_masuk: string;
        jam_pulang: string;
        dikonfigurasi: boolean;
    };

    type HariLibur = { id: number; tanggal: string; keterangan: string };

    type Dispensasi = {
        id: number;
        kelas_id: number | null;
        nama_kelas: string | null;
        tanggal: string;
        jam_pulang_pengganti: string;
        keterangan: string;
        dibuat_oleh: string | null;
    };

    let {
        tab,
        pengaturan,
        jam_harian,
        kelas,
        libur,
        dispensasi,
        pilihan,
    }: {
        tab: 'jam' | 'libur' | 'dispensasi';
        pengaturan: { jam_masuk_default: string; jam_pulang_default: string };
        jam_harian: JamHarianItem[];
        kelas: KelasItem[];
        libur: HariLibur[];
        dispensasi: Dispensasi[];
        pilihan: { kelas: { id: number; nama: string }[] };
    } = $props();

    let editing = $state<KelasItem | null>(null);
    let editingHari = $state<JamHarianItem | null>(null);
    let hapusLibur = $state<HariLibur | null>(null);
    let hapusDispensasi = $state<Dispensasi | null>(null);
    let form = $state({ jam_masuk_default: '', jam_pulang_default: '' });
    let formHari = $state({ jam_masuk: '', jam_pulang: '' });

    function jamSingkat(waktu: string | null): string | null {
        return waktu === null ? null : waktu.slice(0, 5);
    }

    function gantiTab(nilai: string) {
        router.get(
            operasionalUrl({ query: { tab: nilai } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function tanggalIndo(iso: string): string {
        return new Date(`${iso}T00:00:00`).toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });
    }

    function bukaEdit(item: KelasItem) {
        form = {
            jam_masuk_default: jamSingkat(item.jam_masuk_default) ?? '',
            jam_pulang_default: jamSingkat(item.jam_pulang_default) ?? '',
        };
        editing = item;
    }

    function bukaEditHari(item: JamHarianItem) {
        formHari = {
            jam_masuk: item.jam_masuk,
            jam_pulang: item.jam_pulang,
        };
        editingHari = item;
    }
</script>

<AppHead title="Operasional Sekolah" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Operasional"
        title={tab === 'jam'
            ? 'Jam Default Sekolah'
            : tab === 'libur'
              ? 'Hari Libur Sekolah'
              : 'Dispensasi Jam Pulang'}
        description={tab === 'jam'
            ? 'Atur jam masuk dan pulang global. Kelas dapat memakai jam khusus.'
            : tab === 'libur'
              ? 'Kelola daftar hari libur yang berlaku untuk seluruh sekolah.'
              : 'Atur pengecualian jam pulang per tanggal untuk kelas tertentu.'}
        icon={Cog}
    />

    <div
        class="inline-flex w-full gap-1 rounded-2xl border border-border/80 bg-card p-1.5 shadow-sm sm:w-auto"
        role="tablist"
        aria-label="Tab operasional"
    >
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'jam'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
            'jam'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('jam')}
            data-test="tab-jam"
        >
            Jam Default
        </button>
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'libur'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
            'libur'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('libur')}
            data-test="tab-libur"
        >
            Hari Libur
        </button>
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'dispensasi'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
            'dispensasi'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('dispensasi')}
            data-test="tab-dispensasi"
        >
            Dispensasi
        </button>
    </div>

    {#if tab === 'jam'}
    <section class="max-w-md space-y-4 rounded-2xl border border-border/80 bg-card p-5 shadow-card">
        <h2 class="font-medium">Jam default global</h2>
        <Form
            {...OperasionalController.updatePengaturan.form()}
            options={{ preserveScroll: true }}
        >
            {#snippet children({ errors, processing })}
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="global-masuk">Jam masuk</Label>
                        <Input
                            id="global-masuk"
                            type="time"
                            name="jam_masuk_default"
                            value={jamSingkat(pengaturan.jam_masuk_default)}
                            required
                            data-test="input-global-masuk"
                        />
                        <InputError message={errors.jam_masuk_default} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="global-pulang">Jam pulang</Label>
                        <Input
                            id="global-pulang"
                            type="time"
                            name="jam_pulang_default"
                            value={jamSingkat(pengaturan.jam_pulang_default)}
                            required
                            data-test="input-global-pulang"
                        />
                        <InputError message={errors.jam_pulang_default} />
                    </div>
                </div>
                <Button type="submit" class="mt-4 w-full" disabled={processing}>
                    Simpan jam global
                </Button>
            {/snippet}
        </Form>
    </section>

    <section class="space-y-3">
        <h2 class="font-medium">Jam per hari</h2>
        <p class="text-sm text-muted-foreground">
            Jam ini dipakai seluruh kelas yang tidak memiliki jam khusus. Hari tanpa konfigurasi
            mengikuti jam default global.
        </p>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {#each jam_harian as item (item.hari)}
                <button
                    type="button"
                    class="rounded-2xl border border-border/80 bg-card p-4 text-left shadow-sm transition-colors hover:border-primary/40 hover:bg-surface"
                    onclick={() => bukaEditHari(item)}
                    data-test={`jam-hari-${item.hari}`}
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold">{item.label}</span>
                        {#if !item.dikonfigurasi}
                            <span class="rounded-full bg-surface px-2 py-0.5 text-xs text-muted-foreground">
                                Ikut global
                            </span>
                        {/if}
                    </div>
                    <p class="mt-2 font-mono text-sm text-muted-foreground">
                        {item.jam_masuk} – {item.jam_pulang}
                    </p>
                </button>
            {/each}
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="font-medium">Jam per kelas</h2>
        <p class="text-sm text-muted-foreground">
            Kelas tanpa jam khusus otomatis memakai jam default global di atas.
        </p>
        <div class="hidden overflow-hidden rounded-lg border bg-card md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-surface text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kelas</th>
                        <th class="px-4 py-3 font-medium">Jam Masuk</th>
                        <th class="px-4 py-3 font-medium">Jam Pulang</th>
                        <th class="px-4 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    {#each kelas as kelasItem (kelasItem.id)}
                        <tr data-test="baris-jam-kelas">
                            <td class="px-4 py-3 font-medium">{kelasItem.nama}</td>
                            <td class="px-4 py-3">
                                {#if kelasItem.jam_masuk_default === null}
                                    <span class="text-muted-foreground">Ikut global</span>
                                {:else}
                                    <span class="font-mono text-xs">
                                        {jamSingkat(kelasItem.jam_masuk_default)}
                                    </span>
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                {#if kelasItem.jam_pulang_default === null}
                                    <span class="text-muted-foreground">Ikut global</span>
                                {:else}
                                    <span class="font-mono text-xs">
                                        {jamSingkat(kelasItem.jam_pulang_default)}
                                    </span>
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onclick={() => bukaEdit(kelasItem)}
                                    data-test="edit-jam-kelas"
                                >
                                    <Pencil class="size-4" />
                                    Edit
                                </Button>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            {#each kelas as kelasItem (kelasItem.id)}
                <div class="space-y-2 rounded-lg border bg-card p-3" data-test="kartu-jam-kelas">
                    <span class="font-medium">{kelasItem.nama}</span>
                    <p class="text-sm text-muted-foreground">
                        {jamSingkat(kelasItem.jam_masuk_default) ?? 'Ikut global'} –
                        {jamSingkat(kelasItem.jam_pulang_default) ?? 'Ikut global'}
                    </p>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="border-t pt-2"
                        onclick={() => bukaEdit(kelasItem)}
                    >
                        <Pencil class="size-4" />
                        Edit jam kelas
                    </Button>
                </div>
            {/each}
        </div>
    </section>
    {:else if tab === 'libur'}
        <section class="max-w-xl space-y-4">
            <h2 class="font-medium">Tambah hari libur</h2>
            <Form
                {...OperasionalController.storeLibur.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="libur-tanggal">Tanggal</Label>
                        <Input
                            id="libur-tanggal"
                            type="date"
                            name="tanggal"
                            required
                            data-test="input-tanggal-libur"
                        />
                        <InputError message={errors.tanggal} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="libur-keterangan">Keterangan</Label>
                        <Input
                            id="libur-keterangan"
                            name="keterangan"
                            required
                            maxlength={150}
                            placeholder="Mis. Hari Libur Nasional"
                            data-test="input-keterangan-libur"
                        />
                        <InputError message={errors.keterangan} />
                    </div>
                    <Button
                        type="submit"
                        class="mt-2 w-full sm:w-auto"
                        disabled={processing}
                        data-test="simpan-libur"
                    >
                        <Plus class="size-4" />
                        Tambah hari libur
                    </Button>
                {/snippet}
            </Form>
        </section>

        <section class="space-y-3">
            <h2 class="font-medium">Daftar hari libur</h2>
            {#if libur.length === 0}
                <EmptyState
                    icon={CalendarOff}
                    title="Belum ada hari libur"
                    description="Hari libur akan tampil di sini setelah ditambahkan"
                />
            {:else}
                <div class="hidden overflow-hidden rounded-lg border bg-card md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-surface text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Keterangan</th>
                                <th class="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            {#each libur as liburItem (liburItem.id)}
                                <tr data-test="baris-libur">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {tanggalIndo(liburItem.tanggal)}
                                    </td>
                                    <td class="px-4 py-3">{liburItem.keterangan}</td>
                                    <td class="px-4 py-3">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => (hapusLibur = liburItem)}
                                            data-test="hapus-libur"
                                        >
                                            <Trash2 class="size-4" />
                                            Hapus
                                        </Button>
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3 md:hidden">
                    {#each libur as liburItem (liburItem.id)}
                        <div class="space-y-1 rounded-lg border bg-card p-3" data-test="kartu-libur">
                            <span class="font-medium">{tanggalIndo(liburItem.tanggal)}</span>
                            <p class="text-sm text-muted-foreground">{liburItem.keterangan}</p>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="mt-1 border-t pt-2"
                                onclick={() => (hapusLibur = liburItem)}
                            >
                                <Trash2 class="size-4" />
                                Hapus
                            </Button>
                        </div>
                    {/each}
                </div>
            {/if}
        </section>
    {:else}
        <section class="max-w-xl space-y-4">
            <h2 class="font-medium">Tambah dispensasi</h2>
            <Form
                {...OperasionalController.storeDispensasi.form()}
                options={{ preserveScroll: true }}
                resetOnSuccess
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="dispensasi-kelas">Kelas (kosongkan untuk semua kelas)</Label>
                        <select
                            id="dispensasi-kelas"
                            name="kelas_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            data-test="select-kelas-dispensasi"
                        >
                            <option value="">Semua kelas</option>
                            {#each pilihan.kelas as pilihanKelas (pilihanKelas.id)}
                                <option value={pilihanKelas.id}>{pilihanKelas.nama}</option>
                            {/each}
                        </select>
                        <InputError message={errors.kelas_id} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="dispensasi-tanggal">Tanggal</Label>
                        <Input
                            id="dispensasi-tanggal"
                            type="date"
                            name="tanggal"
                            required
                            data-test="input-tanggal-dispensasi"
                        />
                        <InputError message={errors.tanggal} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="dispensasi-jam">Jam pulang pengganti</Label>
                        <Input
                            id="dispensasi-jam"
                            type="time"
                            name="jam_pulang_pengganti"
                            required
                            data-test="input-jam-dispensasi"
                        />
                        <InputError message={errors.jam_pulang_pengganti} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="dispensasi-keterangan">Keterangan</Label>
                        <Input
                            id="dispensasi-keterangan"
                            name="keterangan"
                            required
                            maxlength={150}
                            placeholder="Mis. Kegiatan luar sekolah"
                            data-test="input-keterangan-dispensasi"
                        />
                        <InputError message={errors.keterangan} />
                    </div>
                    <Button
                        type="submit"
                        class="mt-2 w-full sm:w-auto"
                        disabled={processing}
                        data-test="simpan-dispensasi"
                    >
                        <Plus class="size-4" />
                        Tambah dispensasi
                    </Button>
                {/snippet}
            </Form>
        </section>

        <section class="space-y-3">
            <h2 class="font-medium">Daftar dispensasi</h2>
            {#if dispensasi.length === 0}
                <EmptyState
                    icon={Undo2}
                    title="Belum ada dispensasi"
                    description="Dispensasi jam pulang akan tampil di sini setelah ditambahkan"
                />
            {:else}
                <div class="hidden overflow-hidden rounded-lg border bg-card md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-surface text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">Kelas</th>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Jam Pulang</th>
                                <th class="px-4 py-3 font-medium">Keterangan</th>
                                <th class="px-4 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            {#each dispensasi as disp (disp.id)}
                                <tr data-test="baris-dispensasi">
                                    <td class="px-4 py-3 font-medium">
                                        {disp.nama_kelas ?? 'Semua kelas'}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {tanggalIndo(disp.tanggal)}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs">
                                        {disp.jam_pulang_pengganti}
                                    </td>
                                    <td class="px-4 py-3">{disp.keterangan}</td>
                                    <td class="px-4 py-3">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => (hapusDispensasi = disp)}
                                            data-test="hapus-dispensasi"
                                        >
                                            <Trash2 class="size-4" />
                                            Hapus
                                        </Button>
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3 md:hidden">
                    {#each dispensasi as disp (disp.id)}
                        <div class="space-y-1 rounded-lg border bg-card p-3" data-test="kartu-dispensasi">
                            <span class="font-medium">{disp.nama_kelas ?? 'Semua kelas'}</span>
                            <p class="text-sm text-muted-foreground">
                                {tanggalIndo(disp.tanggal)} — pulang {disp.jam_pulang_pengganti}
                            </p>
                            <p class="text-sm text-muted-foreground">{disp.keterangan}</p>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="mt-1 border-t pt-2"
                                onclick={() => (hapusDispensasi = disp)}
                            >
                                <Trash2 class="size-4" />
                                Hapus
                            </Button>
                        </div>
                    {/each}
                </div>
            {/if}
        </section>
    {/if}
</div>

{#if editingHari}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                editingHari = null;
            }
        }}
    >
        <DialogContent>
            {@const item = editingHari}
            <Form
                {...OperasionalController.updateJamHarian.form(item.hari)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editingHari = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Jam operasional — {item.label}</DialogTitle>
                    <DialogDescription>
                        Atur jam masuk dan pulang seluruh kelas pada hari ini.
                    </DialogDescription>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="hari-masuk">Jam masuk</Label>
                            <Input
                                id="hari-masuk"
                                type="time"
                                name="jam_masuk"
                                bind:value={formHari.jam_masuk}
                                required
                                data-test="input-jam-masuk-hari"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="hari-pulang">Jam pulang</Label>
                            <Input
                                id="hari-pulang"
                                type="time"
                                name="jam_pulang"
                                bind:value={formHari.jam_pulang}
                                required
                                data-test="input-jam-pulang-hari"
                            />
                        </div>
                    </div>
                    <InputError message={errors.jam_masuk} />
                    <InputError message={errors.jam_pulang} />
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (editingHari = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing} data-test="simpan-jam-hari">
                            Simpan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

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
                {...OperasionalController.updateJamKelas.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editing = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Jam kelas — {item.nama}</DialogTitle>
                    <DialogDescription>
                        Kosongkan kedua jam agar kelas mengikuti jam default global sekolah
                    </DialogDescription>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="kelas-masuk">Jam masuk</Label>
                            <Input
                                id="kelas-masuk"
                                type="time"
                                name="jam_masuk_default"
                                bind:value={form.jam_masuk_default}
                                data-test="input-jam-masuk-kelas"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label for="kelas-pulang">Jam pulang</Label>
                            <Input
                                id="kelas-pulang"
                                type="time"
                                name="jam_pulang_default"
                                bind:value={form.jam_pulang_default}
                                data-test="input-jam-pulang-kelas"
                            />
                        </div>
                    </div>
                    <InputError message={errors.jam_masuk_default} />
                    <InputError message={errors.jam_pulang_default} />
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (editing = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing} data-test="simpan-jam-kelas">
                            Simpan
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

{#if hapusLibur}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                hapusLibur = null;
            }
        }}
    >
        <DialogContent>
            {@const item = hapusLibur}
            <Form
                {...OperasionalController.destroyLibur.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (hapusLibur = null)}
            >
                {#snippet children({ processing })}
                    <DialogTitle>Hapus hari libur</DialogTitle>
                    <DialogDescription>
                        {tanggalIndo(item.tanggal)} — {item.keterangan} akan dihapus dari daftar
                        hari libur.
                    </DialogDescription>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (hapusLibur = null)}>
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                            data-test="konfirmasi-hapus-libur"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

{#if hapusDispensasi}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                hapusDispensasi = null;
            }
        }}
    >
        <DialogContent>
            {@const item = hapusDispensasi}
            <Form
                {...OperasionalController.destroyDispensasi.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (hapusDispensasi = null)}
            >
                {#snippet children({ processing })}
                    <DialogTitle>Hapus dispensasi</DialogTitle>
                    <DialogDescription>
                        Dispensasi {item.nama_kelas ?? 'Semua kelas'} pada {tanggalIndo(item.tanggal)} akan dihapus.
                    </DialogDescription>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (hapusDispensasi = null)}>
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                            data-test="konfirmasi-hapus-dispensasi"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
