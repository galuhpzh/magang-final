<script module lang="ts">
    import { mataPelajaran as mataPelajaranRoute } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Mata Pelajaran',
                href: mataPelajaranRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import BookOpen from '@lucide/svelte/icons/book-open';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import Search from '@lucide/svelte/icons/search';
    import Trash2 from '@lucide/svelte/icons/trash-2';
    import UserCog from '@lucide/svelte/icons/user-cog';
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
    import MataPelajaranController from '@/actions/App/Http/Controllers/Admin/MataPelajaranController';
    import { mataPelajaran as mataPelajaranUrl } from '@/routes/admin';

    type Mapel = {
        id: number;
        kode: string;
        nama: string;
        pengampu: { id: number; name: string; is_active: boolean }[];
    };

    let {
        filters,
        mapel,
        pilihan,
    }: {
        filters: { q: string };
        mapel: Mapel[];
        pilihan: {
            guru: { id: number; name: string; nip: string | null; is_active: boolean }[];
        };
    } = $props();

    let q = $state('');
    let dialogTambah = $state(false);
    let editing = $state<Mapel | null>(null);
    let kelola = $state<Mapel | null>(null);
    let hapus = $state<Mapel | null>(null);

    $effect.pre(() => {
        q = filters.q;
    });

    function terapkanFilter(event: SubmitEvent) {
        event.preventDefault();
        router.get(
            mataPelajaranUrl({ query: { q } }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }
</script>

<AppHead title="Mata Pelajaran" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Manajemen"
        title="Data Mata Pelajaran"
        description="Daftar mata pelajaran beserta guru pengampu."
        icon={BookOpen}
    >
        {#snippet actions()}
            <Button
                type="button"
                onclick={() => (dialogTambah = true)}
                data-test="tambah-mapel"
            >
                <Plus class="size-4" />
                Tambah Mata Pelajaran
            </Button>
        {/snippet}
    </PageHeader>

    <form class="flex flex-col gap-2 sm:flex-row sm:items-center" onsubmit={terapkanFilter}>
        <div class="relative flex-1">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                type="search"
                name="q"
                bind:value={q}
                placeholder="Cari nama atau kode mata pelajaran…"
                class="h-11 pl-9"
                data-test="input-cari-mapel"
            />
        </div>
        <Button type="submit" variant="outline" class="sm:w-auto">Cari</Button>
    </form>

    {#if mapel.length === 0}
        <EmptyState
            icon={BookOpen}
            title={q !== '' ? 'Tidak ada mata pelajaran yang cocok' : 'Belum ada mata pelajaran'}
            description={q !== ''
                ? 'Coba kata kunci lain'
                : 'Mata pelajaran akan tampil di sini setelah ditambahkan'}
        />
    {:else}
        <div class="hidden overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-surface-2/70 text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kode</th>
                        <th class="px-4 py-3 font-medium">Mata Pelajaran</th>
                        <th class="px-4 py-3 font-medium">Pengampu</th>
                        <th class="px-4 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    {#each mapel as mapelItem (mapelItem.id)}
                        <tr data-test="baris-mapel">
                            <td class="px-4 py-3 font-mono text-xs">{mapelItem.kode}</td>
                            <td class="px-4 py-3 font-medium">{mapelItem.nama}</td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {#if mapelItem.pengampu.length === 0}
                                    —
                                {:else}
                                    {mapelItem.pengampu
                                        .map((guru) => guru.name + (guru.is_active ? '' : ' (nonaktif)'))
                                        .join(', ')}
                                {/if}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onclick={() => (kelola = mapelItem)}
                                        data-test="kelola-pengampu"
                                    >
                                        <UserCog class="size-4" />
                                        Pengampu
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onclick={() => (editing = mapelItem)}
                                        data-test="edit-mapel"
                                    >
                                        <Pencil class="size-4" />
                                        Edit
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onclick={() => (hapus = mapelItem)}
                                        data-test="hapus-mapel"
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
            {#each mapel as mapelItem (mapelItem.id)}
                <div class="space-y-2 rounded-2xl border border-border/80 bg-card p-4 shadow-sm" data-test="kartu-mapel">
                    <div class="flex items-start justify-between gap-2">
                        <span class="font-medium">{mapelItem.nama}</span>
                        <span
                            class="inline-flex h-6 w-fit items-center gap-1 rounded-sm bg-accent-soft px-2 text-xs font-medium whitespace-nowrap text-primary [&>svg]:size-3"
                        >
                            {mapelItem.kode}
                        </span>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        {#if mapelItem.pengampu.length === 0}
                            Belum ada pengampu
                        {:else}
                            {mapelItem.pengampu.map((guru) => guru.name).join(', ')}
                        {/if}
                    </p>
                    <div class="flex flex-wrap gap-1 border-t pt-2">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onclick={() => (kelola = mapelItem)}
                        >
                            <UserCog class="size-4" />
                            Pengampu
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onclick={() => (editing = mapelItem)}
                        >
                            <Pencil class="size-4" />
                            Edit
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onclick={() => (hapus = mapelItem)}
                        >
                            <Trash2 class="size-4" />
                            Hapus
                        </Button>
                    </div>
                </div>
            {/each}
        </div>
    {/if}
</div>

<Dialog bind:open={dialogTambah}>
    <DialogContent>
        <Form
            {...MataPelajaranController.store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => (dialogTambah = false)}
            resetOnSuccess
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>Tambah Mata Pelajaran</DialogTitle>
                <DialogDescription>Isi kode dan nama mata pelajaran baru</DialogDescription>
                <div class="grid gap-2">
                    <Label for="tambah-kode-mapel">Kode</Label>
                    <Input id="tambah-kode-mapel" name="kode" required placeholder="Mis. PWP" />
                    <InputError message={errors.kode} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-nama-mapel">Nama mata pelajaran</Label>
                    <Input
                        id="tambah-nama-mapel"
                        name="nama"
                        required
                        placeholder="Mis. Pemrograman Web dan Perangkat Bergerak"
                    />
                    <InputError message={errors.nama} />
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" onclick={() => (dialogTambah = false)}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={processing}>Simpan</Button>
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
                {...MataPelajaranController.update.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editing = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Edit mata pelajaran</DialogTitle>
                    <DialogDescription>Perbarui kode dan nama mata pelajaran</DialogDescription>
                    <div class="grid gap-2">
                        <Label for="edit-kode-mapel">Kode</Label>
                        <Input id="edit-kode-mapel" name="kode" required value={item.kode} />
                        <InputError message={errors.kode} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-nama-mapel">Nama mata pelajaran</Label>
                        <Input id="edit-nama-mapel" name="nama" required value={item.nama} />
                        <InputError message={errors.nama} />
                    </div>
                    <DialogFooter>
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

{#if kelola}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                kelola = null;
            }
        }}
    >
        <DialogContent>
            {@const item = kelola}
            <Form
                {...MataPelajaranController.syncPengampu.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (kelola = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Guru Pengampu — {item.nama}</DialogTitle>
                    <DialogDescription>
                        Centang guru yang mengampu mata pelajaran ini. Pengampu yang masih
                        memiliki jadwal tidak bisa dicabut.
                    </DialogDescription>
                    <div class="max-h-64 space-y-1 overflow-y-auto rounded-md border p-2">
                        {#each pilihan.guru as guru (guru.id)}
                            <label
                                class="flex cursor-pointer items-center gap-2 rounded-sm px-1 py-1 text-sm hover:bg-surface"
                            >
                                <input
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                    name="guru_ids[]"
                                    value={guru.id}
                                    checked={item.pengampu.some((p) => p.id === guru.id)}
                                />
                                <span class="min-w-0 flex-1 truncate">
                                    {guru.name}{guru.nip ? ` (${guru.nip})` : ''}
                                    {#if !guru.is_active}
                                        <span class="text-muted-foreground">· nonaktif</span>
                                    {/if}
                                </span>
                            </label>
                        {/each}
                    </div>
                    <InputError message={errors.guru_ids} />
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (kelola = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing} data-test="simpan-pengampu">
                            Simpan pengampu
                        </Button>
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
                {...MataPelajaranController.destroy.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (hapus = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Hapus mata pelajaran</DialogTitle>
                    <DialogDescription>
                        {item.nama} beserta daftar pengampunya akan dihapus permanen. Mata
                        pelajaran hanya bisa dihapus jika belum dipakai jadwal pelajaran.
                    </DialogDescription>
                    <InputError message={errors.hapus} />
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
