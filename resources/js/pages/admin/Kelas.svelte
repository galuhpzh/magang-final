<script module lang="ts">
    import { kelas as kelasRoute } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Kelas',
                href: kelasRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import Clock from '@lucide/svelte/icons/clock';
    import Layers from '@lucide/svelte/icons/layers';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import School from '@lucide/svelte/icons/school';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import Users from '@lucide/svelte/icons/users';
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
    import JurusanController from '@/actions/App/Http/Controllers/Admin/JurusanController';
    import KelasController from '@/actions/App/Http/Controllers/Admin/KelasController';
    import { kelas as kelasUrl } from '@/routes/admin';

    type Anggota = {
        id: number;
        tahun_ajaran: string;
        siswa: { id: number; name: string; nis: string | null } | null;
    };

    type Kelas = {
        id: number;
        nama: string;
        tingkat: number;
        jurusan: { id: number; kode: string; nama: string };
        wali: { id: number; name: string; nip: string | null } | null;
        jam_masuk: string;
        jam_pulang: string;
        jumlah_siswa: number;
        anggota: Anggota[];
    };

    type Jurusan = {
        id: number;
        kode: string;
        nama: string;
        jumlah_kelas: number;
    };

    type HalamanKelas = {
        data: Kelas[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };

    type JenisHapus =
        | { jenis: 'kelas'; id: number; nama: string }
        | { jenis: 'jurusan'; id: number; nama: string };

    let {
        tab,
        filters,
        kelas,
        jurusan,
        pilihan,
    }: {
        tab: 'kelas' | 'jurusan';
        filters: { q: string };
        kelas: HalamanKelas;
        jurusan: Jurusan[];
        pilihan: {
            jurusan: { id: number; kode: string; nama: string }[];
            wali: { id: number; name: string; nip: string | null }[];
            siswa: { id: number; name: string; nis: string | null }[];
        };
    } = $props();

    let q = $state('');
    let dialogTambahKelas = $state(false);
    let dialogTambahJurusan = $state(false);
    let editingKelas = $state<Kelas | null>(null);
    let editingJurusan = $state<Jurusan | null>(null);
    let hapus = $state<JenisHapus | null>(null);
    let anggotaTarget = $state<Kelas | null>(null);
    let hapusAnggotaId = $state<number | null>(null);

    $effect.pre(() => {
        q = filters.q;
    });

    /* Jaga dialog anggota tetap sinkron setelah data kelas dimuat ulang. */
    $effect.pre(() => {
        if (anggotaTarget !== null) {
            anggotaTarget =
                kelas.data.find((item) => item.id === anggotaTarget?.id) ?? null;
        }
    });

    function kunjungi(parameter: Record<string, string | number>) {
        router.get(
            kelasUrl({ query: { tab, q, ...parameter } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function terapkanFilter(event: SubmitEvent) {
        event.preventDefault();
        kunjungi({ page: 1 });
    }

    function gantiTab(target: 'kelas' | 'jurusan') {
        router.get(
            kelasUrl({ query: { tab: target, q } }),
            {},
            { preserveScroll: true },
        );
    }

    function bukaEditKelas(item: Kelas) {
        editingKelas = item;
    }

    function bukaEditJurusan(item: Jurusan) {
        editingJurusan = item;
    }
</script>

<AppHead title="Kelas" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Manajemen"
        title="Data Kelas"
        description={tab === 'kelas'
            ? 'Daftar kelas beserta jurusan, wali kelas, dan jam masuk/pulang.'
            : 'Daftar jurusan di sekolah.'}
        icon={Layers}
    >
        {#snippet actions()}
            <Button
                type="button"
                onclick={() =>
                    tab === 'kelas'
                        ? (dialogTambahKelas = true)
                        : (dialogTambahJurusan = true)}
                data-test="tambah-kelas"
            >
                <Plus class="size-4" />
                {tab === 'kelas' ? 'Tambah Kelas' : 'Tambah Jurusan'}
            </Button>
        {/snippet}
    </PageHeader>

    <div
        class="inline-flex w-full gap-1 rounded-2xl border border-border/80 bg-card p-1.5 shadow-sm sm:w-auto"
        role="tablist"
        aria-label="Tab kelas"
    >
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'kelas'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
            'kelas'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('kelas')}
            data-test="tab-kelas"
        >
            <School class="size-4" />
            Kelas
        </button>
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'jurusan'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
            'jurusan'
                ? 'bg-accent-soft text-primary'
                : 'text-muted-foreground hover:bg-surface'}"
            onclick={() => gantiTab('jurusan')}
            data-test="tab-jurusan"
        >
            <Layers class="size-4" />
            Jurusan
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
                placeholder={tab === 'kelas'
                    ? 'Cari nama kelas atau jurusan…'
                    : 'Cari nama atau kode jurusan…'}
                class="h-11 pl-9"
                data-test="input-cari-kelas"
            />
        </div>
        <Button type="submit" variant="outline" class="sm:w-auto">Cari</Button>
    </form>

    {#if tab === 'kelas'}
        {#if kelas.data.length === 0}
            <EmptyState
                icon={School}
                title={q !== '' ? 'Tidak ada kelas yang cocok' : 'Belum ada kelas'}
                description={q !== ''
                    ? 'Coba kata kunci lain'
                    : 'Kelas akan tampil di sini setelah ditambahkan'}
            />
        {:else}
            <div class="hidden overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-surface-2/70 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kelas</th>
                            <th class="px-4 py-3 font-medium">Jurusan</th>
                            <th class="px-4 py-3 font-medium">Wali Kelas</th>
                            <th class="px-4 py-3 font-medium">Jam Masuk–Pulang</th>
                            <th class="px-4 py-3 font-medium">Siswa</th>
                            <th class="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        {#each kelas.data as kelasItem (kelasItem.id)}
                            <tr data-test="baris-kelas">
                                <td class="px-4 py-3 font-medium">{kelasItem.nama}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                                    >
                                        {kelasItem.jurusan.kode}
                                    </span>
                                    <span class="ml-2 text-muted-foreground">
                                        {kelasItem.jurusan.nama}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {kelasItem.wali?.name ?? '—'}
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">
                                    {kelasItem.jam_masuk}–{kelasItem.jam_pulang}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-surface px-2 text-xs font-medium whitespace-nowrap [&>svg]:size-3"
                                    >
                                        <Users />
                                        {kelasItem.jumlah_siswa} siswa
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => (anggotaTarget = kelasItem)}
                                            data-test="kelola-siswa"
                                        >
                                            <Users class="size-4" />
                                            Siswa
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => bukaEditKelas(kelasItem)}
                                            data-test="edit-kelas"
                                        >
                                            <Pencil class="size-4" />
                                            Edit
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() =>
                                                (hapus = {
                                                    jenis: 'kelas',
                                                    id: kelasItem.id,
                                                    nama: kelasItem.nama,
                                                })}
                                            data-test="hapus-kelas"
                                        >
                                            <Trash2 class="size-4" />
                                            Hapus
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            <div class="space-y-3 md:hidden">
                {#each kelas.data as kelasItem (kelasItem.id)}
                    <div class="space-y-2 rounded-2xl border border-border/80 bg-card p-4 shadow-sm" data-test="kartu-kelas">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-medium">{kelasItem.nama}</span>
                            <span
                                class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                            >
                                {kelasItem.jurusan.kode}
                            </span>
                        </div>
                        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                            <dt class="text-muted-foreground">Wali</dt>
                            <dd>{kelasItem.wali?.name ?? '—'}</dd>
                            <dt class="text-muted-foreground">Jam</dt>
                            <dd class="font-mono text-xs">
                                {kelasItem.jam_masuk}–{kelasItem.jam_pulang}
                            </dd>
                            <dt class="text-muted-foreground">Siswa</dt>
                            <dd>{kelasItem.jumlah_siswa}</dd>
                        </dl>
                        <div class="flex flex-wrap gap-1 border-t pt-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() => (anggotaTarget = kelasItem)}
                            >
                                <Users class="size-4" />
                                Siswa
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() => bukaEditKelas(kelasItem)}
                            >
                                <Pencil class="size-4" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() =>
                                    (hapus = {
                                        jenis: 'kelas',
                                        id: kelasItem.id,
                                        nama: kelasItem.nama,
                                    })}
                            >
                                <Trash2 class="size-4" />
                                Hapus
                            </Button>
                        </div>
                    </div>
                {/each}
            </div>

            {#if kelas.last_page > 1}
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-muted-foreground">
                        Menampilkan {kelas.from}–{kelas.to} dari {kelas.total}
                    </p>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={kelas.current_page <= 1}
                            onclick={() => kunjungi({ page: kelas.current_page - 1 })}
                        >
                            Sebelumnya
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={kelas.current_page >= kelas.last_page}
                            onclick={() => kunjungi({ page: kelas.current_page + 1 })}
                        >
                            Berikutnya
                        </Button>
                    </div>
                </div>
            {/if}
        {/if}
    {:else}
        {#if jurusan.length === 0}
            <EmptyState
                icon={Layers}
                title={q !== '' ? 'Tidak ada jurusan yang cocok' : 'Belum ada jurusan'}
                description={q !== ''
                    ? 'Coba kata kunci lain'
                    : 'Jurusan akan tampil di sini setelah ditambahkan'}
            />
        {:else}
            <div class="hidden overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-surface-2/70 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-4 py-3 font-medium">Kode</th>
                            <th class="px-4 py-3 font-medium">Nama Jurusan</th>
                            <th class="px-4 py-3 font-medium">Jumlah Kelas</th>
                            <th class="px-4 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        {#each jurusan as jurusanItem (jurusanItem.id)}
                            <tr data-test="baris-jurusan">
                                <td class="px-4 py-3 font-mono text-xs">{jurusanItem.kode}</td>
                                <td class="px-4 py-3 font-medium">{jurusanItem.nama}</td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {jurusanItem.jumlah_kelas} kelas
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => bukaEditJurusan(jurusanItem)}
                                            data-test="edit-jurusan"
                                        >
                                            <Pencil class="size-4" />
                                            Edit
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() =>
                                                (hapus = {
                                                    jenis: 'jurusan',
                                                    id: jurusanItem.id,
                                                    nama: jurusanItem.nama,
                                                })}
                                            data-test="hapus-jurusan"
                                        >
                                            <Trash2 class="size-4" />
                                            Hapus
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            <div class="space-y-3 md:hidden">
                {#each jurusan as jurusanItem (jurusanItem.id)}
                    <div class="space-y-2 rounded-2xl border border-border/80 bg-card p-4 shadow-sm" data-test="kartu-jurusan">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-medium">{jurusanItem.nama}</span>
                            <span
                                class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                            >
                                {jurusanItem.kode}
                            </span>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {jurusanItem.jumlah_kelas} kelas
                        </p>
                        <div class="flex flex-wrap gap-1 border-t pt-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() => bukaEditJurusan(jurusanItem)}
                            >
                                <Pencil class="size-4" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() =>
                                    (hapus = {
                                        jenis: 'jurusan',
                                        id: jurusanItem.id,
                                        nama: jurusanItem.nama,
                                    })}
                            >
                                <Trash2 class="size-4" />
                                Hapus
                            </Button>
                        </div>
                    </div>
                {/each}
            </div>
        {/if}
    {/if}
</div>

<Dialog bind:open={dialogTambahKelas}>
    <DialogContent>
        <Form
            {...KelasController.store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => (dialogTambahKelas = false)}
            resetOnSuccess
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>Tambah Kelas</DialogTitle>
                <DialogDescription>
                    Isi data kelas baru beserta jurusan dan jam belajarnya
                </DialogDescription>
                <div class="grid gap-2">
                    <Label for="tambah-nama-kelas">Nama kelas</Label>
                    <Input
                        id="tambah-nama-kelas"
                        name="nama"
                        required
                        placeholder="Mis. XI TKJ 1"
                    />
                    <InputError message={errors.nama} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-tingkat">Tingkat</Label>
                    <select
                        id="tambah-tingkat"
                        name="tingkat"
                        required
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                    >
                        {#each [10, 11, 12] as tingkat (tingkat)}
                            <option value={tingkat}>
                                {tingkat === 10 ? 'X (10)' : tingkat === 11 ? 'XI (11)' : 'XII (12)'}
                            </option>
                        {/each}
                    </select>
                    <InputError message={errors.tingkat} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-jurusan">Jurusan</Label>
                    <select
                        id="tambah-jurusan"
                        name="jurusan_id"
                        required
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                    >
                        {#each pilihan.jurusan as jurusanItem (jurusanItem.id)}
                            <option value={jurusanItem.id}>
                                {jurusanItem.kode} — {jurusanItem.nama}
                            </option>
                        {/each}
                    </select>
                    <InputError message={errors.jurusan_id} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-wali-kelas">Wali kelas</Label>
                    <select
                        id="tambah-wali-kelas"
                        name="wali_kelas_id"
                        class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                    >
                        <option value="">— Belum ditentukan —</option>
                        {#each pilihan.wali as guru (guru.id)}
                            <option value={guru.id}>
                                {guru.name}{guru.nip ? ` (${guru.nip})` : ''}
                            </option>
                        {/each}
                    </select>
                    <InputError message={errors.wali_kelas_id} />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="tambah-jam-masuk">Jam masuk</Label>
                        <Input id="tambah-jam-masuk" type="time" name="jam_masuk_default" required />
                        <InputError message={errors.jam_masuk_default} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="tambah-jam-pulang">Jam pulang</Label>
                        <Input
                            id="tambah-jam-pulang"
                            type="time"
                            name="jam_pulang_default"
                            required
                        />
                        <InputError message={errors.jam_pulang_default} />
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (dialogTambahKelas = false)}
                    >
                        Batal
                    </Button>
                    <Button type="submit" disabled={processing}>Simpan</Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>

{#if editingKelas}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                editingKelas = null;
            }
        }}
    >
        <DialogContent>
            {@const item = editingKelas}
            <Form
                {...KelasController.update.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editingKelas = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Edit {item.nama}</DialogTitle>
                    <DialogDescription>
                        Perbarui data kelas, wali kelas, dan jam belajarnya
                    </DialogDescription>
                    <div class="grid gap-2">
                        <Label for="edit-nama-kelas">Nama kelas</Label>
                        <Input id="edit-nama-kelas" name="nama" required value={item.nama} />
                        <InputError message={errors.nama} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-tingkat">Tingkat</Label>
                        <select
                            id="edit-tingkat"
                            name="tingkat"
                            required
                            class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        >
                            {#each [10, 11, 12] as tingkat (tingkat)}
                                <option value={tingkat} selected={item.tingkat === tingkat}>
                                    {tingkat === 10
                                        ? 'X (10)'
                                        : tingkat === 11
                                            ? 'XI (11)'
                                            : 'XII (12)'}
                                </option>
                            {/each}
                        </select>
                        <InputError message={errors.tingkat} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-jurusan">Jurusan</Label>
                        <select
                            id="edit-jurusan"
                            name="jurusan_id"
                            required
                            class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        >
                            {#each pilihan.jurusan as jurusanItem (jurusanItem.id)}
                                <option value={jurusanItem.id} selected={item.jurusan.id === jurusanItem.id}>
                                    {jurusanItem.kode} — {jurusanItem.nama}
                                </option>
                            {/each}
                        </select>
                        <InputError message={errors.jurusan_id} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-wali-kelas">Wali kelas</Label>
                        <select
                            id="edit-wali-kelas"
                            name="wali_kelas_id"
                            class="h-9 rounded-md border border-input bg-card px-3 text-sm"
                        >
                            <option value="">— Belum ditentukan —</option>
                            {#each pilihan.wali as guru (guru.id)}
                                <option value={guru.id} selected={item.wali?.id === guru.id}>
                                    {guru.name}{guru.nip ? ` (${guru.nip})` : ''}
                                </option>
                            {/each}
                        </select>
                        <InputError message={errors.wali_kelas_id} />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-2">
                            <Label for="edit-jam-masuk">Jam masuk</Label>
                            <Input
                                id="edit-jam-masuk"
                                type="time"
                                name="jam_masuk_default"
                                required
                                value={item.jam_masuk}
                            />
                            <InputError message={errors.jam_masuk_default} />
                        </div>
                        <div class="grid gap-2">
                            <Label for="edit-jam-pulang">Jam pulang</Label>
                            <Input
                                id="edit-jam-pulang"
                                type="time"
                                name="jam_pulang_default"
                                required
                                value={item.jam_pulang}
                            />
                            <InputError message={errors.jam_pulang_default} />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (editingKelas = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>Simpan</Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

<Dialog bind:open={dialogTambahJurusan}>
    <DialogContent>
        <Form
            {...JurusanController.store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => (dialogTambahJurusan = false)}
            resetOnSuccess
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>Tambah Jurusan</DialogTitle>
                <DialogDescription>Isi kode dan nama jurusan baru</DialogDescription>
                <div class="grid gap-2">
                    <Label for="tambah-kode-jurusan">Kode jurusan</Label>
                    <Input id="tambah-kode-jurusan" name="kode" required placeholder="Mis. TKJ" />
                    <InputError message={errors.kode} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-nama-jurusan">Nama jurusan</Label>
                    <Input
                        id="tambah-nama-jurusan"
                        name="nama"
                        required
                        placeholder="Mis. Teknik Komputer dan Jaringan"
                    />
                    <InputError message={errors.nama} />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => (dialogTambahJurusan = false)}
                    >
                        Batal
                    </Button>
                    <Button type="submit" disabled={processing}>Simpan</Button>
                </DialogFooter>
            {/snippet}
        </Form>
    </DialogContent>
</Dialog>

{#if editingJurusan}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                editingJurusan = null;
            }
        }}
    >
        <DialogContent>
            {@const item = editingJurusan}
            <Form
                {...JurusanController.update.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editingJurusan = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Edit jurusan</DialogTitle>
                    <DialogDescription>Perbarui kode dan nama jurusan</DialogDescription>
                    <div class="grid gap-2">
                        <Label for="edit-kode-jurusan">Kode jurusan</Label>
                        <Input id="edit-kode-jurusan" name="kode" required value={item.kode} />
                        <InputError message={errors.kode} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-nama-jurusan">Nama jurusan</Label>
                        <Input id="edit-nama-jurusan" name="nama" required value={item.nama} />
                        <InputError message={errors.nama} />
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (editingJurusan = null)}>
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
            {@const target = hapus}
            <DialogTitle>Hapus {target.jenis}</DialogTitle>
            <DialogDescription>
                {target.nama} akan dihapus permanen. Kelas hanya bisa dihapus jika sudah tidak
                memiliki siswa, jadwal, atau dispensasi; jurusan hanya jika belum memiliki kelas.
            </DialogDescription>
            {#if target.jenis === 'kelas'}
                <Form
                    {...KelasController.destroy.form(target.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => (hapus = null)}
                >
                    {#snippet children({ errors, processing })}
                        <InputError message={errors.hapus} />
                        <DialogFooter>
                            <Button type="button" variant="outline" onclick={() => (hapus = null)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive" disabled={processing} data-test="konfirmasi-hapus">
                                Hapus
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {:else}
                <Form
                    {...JurusanController.destroy.form(target.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => (hapus = null)}
                >
                    {#snippet children({ errors, processing })}
                        <InputError message={errors.hapus} />
                        <DialogFooter>
                            <Button type="button" variant="outline" onclick={() => (hapus = null)}>
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive" disabled={processing} data-test="konfirmasi-hapus">
                                Hapus
                            </Button>
                        </DialogFooter>
                    {/snippet}
                </Form>
            {/if}
        </DialogContent>
    </Dialog>
{/if}

{#if anggotaTarget}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                anggotaTarget = null;
                hapusAnggotaId = null;
            }
        }}
    >
        <DialogContent>
            {@const item = anggotaTarget}
            <DialogTitle>Siswa — {item.nama}</DialogTitle>
            <DialogDescription>
                Daftar anggota per tahun ajaran dan form untuk menambah siswa baru ke kelas
                ini.
            </DialogDescription>

            <Form
                {...KelasController.storeAnggota.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (hapusAnggotaId = null)}
                resetOnSuccess
            >
                {#snippet children({ errors, processing })}
                    <div class="grid gap-2">
                        <Label for="anggota-tahun">Tahun ajaran</Label>
                        <Input
                            id="anggota-tahun"
                            name="tahun_ajaran"
                            required
                            maxlength={9}
                            placeholder="2025/2026"
                        />
                        <InputError message={errors.tahun_ajaran} />
                    </div>
                    <div class="grid gap-2">
                        <Label>Pilih siswa</Label>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-md border p-2">
                            {#if pilihan.siswa.length === 0}
                                <p class="text-sm text-muted-foreground">
                                    Semua siswa sudah terdaftar di kelas.
                                </p>
                            {:else}
                                {#each pilihan.siswa as siswa (siswa.id)}
                                    <label
                                        class="flex cursor-pointer items-center gap-2 rounded-sm px-1 py-0.5 text-sm hover:bg-surface"
                                    >
                                        <input
                                            type="checkbox"
                                            class="size-4 rounded border-input"
                                            name="siswa_ids[]"
                                            value={siswa.id}
                                        />
                                        <span class="min-w-0 flex-1 truncate">{siswa.name}</span>
                                        <span class="font-mono text-xs text-muted-foreground">
                                            {siswa.nis}
                                        </span>
                                    </label>
                                {/each}
                            {/if}
                        </div>
                        <InputError message={errors.siswa_ids} />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (anggotaTarget = null)}
                        >
                            Tutup
                        </Button>
                        <Button type="submit" disabled={processing} data-test="simpan-anggota">
                            Tambah siswa
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>

            {#if item.anggota.length > 0}
                <div class="border-t pt-3">
                    <h3 class="text-sm font-medium">Anggota kelas ({item.anggota.length})</h3>
                    <ul class="mt-2 max-h-52 space-y-1 overflow-y-auto">
                        {#each item.anggota as anggota (anggota.id)}
                            <li
                                class="flex items-center justify-between gap-2 rounded-md border px-2 py-1.5 text-sm"
                                data-test="baris-anggota"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">
                                        {anggota.siswa?.name ?? 'Siswa'}
                                    </span>
                                    <span class="font-mono text-xs text-muted-foreground">
                                        {anggota.siswa?.nis} · {anggota.tahun_ajaran}
                                    </span>
                                </span>
                                {#if hapusAnggotaId === anggota.id}
                                    <span class="flex shrink-0 items-center gap-1">
                                        <Form
                                            {...KelasController.destroyAnggota.form([
                                                item.id,
                                                anggota.id,
                                            ])}
                                            options={{ preserveScroll: true }}
                                            onSuccess={() => (hapusAnggotaId = null)}
                                        >
                                            {#snippet children({ processing })}
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    variant="destructive"
                                                    disabled={processing}
                                                    data-test="konfirmasi-hapus-anggota"
                                                >
                                                    Keluarkan
                                                </Button>
                                            {/snippet}
                                        </Form>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onclick={() => (hapusAnggotaId = null)}
                                        >
                                            Batal
                                        </Button>
                                    </span>
                                {:else}
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onclick={() => (hapusAnggotaId = anggota.id)}
                                        data-test="hapus-anggota"
                                    >
                                        <Trash2 class="size-4" />
                                        Keluarkan
                                    </Button>
                                {/if}
                            </li>
                        {/each}
                    </ul>
                </div>
            {/if}
        </DialogContent>
    </Dialog>
{/if}
