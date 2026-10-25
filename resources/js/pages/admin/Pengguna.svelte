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
    import { Form, router } from '@inertiajs/svelte';
    import Check from '@lucide/svelte/icons/check';
    import GraduationCap from '@lucide/svelte/icons/graduation-cap';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Plus from '@lucide/svelte/icons/plus';
    import School from '@lucide/svelte/icons/school';
    import Search from '@lucide/svelte/icons/search';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import UserCheck from '@lucide/svelte/icons/user-check';
    import UserRound from '@lucide/svelte/icons/user-round';
    import UserX from '@lucide/svelte/icons/user-x';
    import Users from '@lucide/svelte/icons/users';
    import X from '@lucide/svelte/icons/x';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import {
        Dialog,
        DialogContent,
        DialogDescription,
        DialogFooter,
        DialogTitle,
    } from '@/components/ui/dialog';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import PenggunaController from '@/actions/App/Http/Controllers/Admin/PenggunaController';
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
        user,
    }: {
        tab: 'siswa' | 'guru';
        filters: { q: string; status: string };
        pengguna: HalamanPengguna;
        user?: { id: number } | null;
    } = $props();

    let q = $state('');
    let status = $state('semua');
    let dialogTambah = $state(false);
    let editing = $state<Pengguna | null>(null);
    let konfirmasi = $state<Pengguna | null>(null);
    let resetTarget = $state<Pengguna | null>(null);
    let resetSandi = $state('');
    let waliKelas = $state(false);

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

    function bukaTambah() {
        waliKelas = false;
        dialogTambah = true;
    }

    function bukaEdit(item: Pengguna) {
        waliKelas = item.is_wali_kelas;
        editing = item;
    }

    function bukaReset(item: Pengguna) {
        resetSandi = '';
        resetTarget = item;
    }

    /**
     * Kata sandi acak untuk tombol generate — mengisi kolom, bukan langsung menyimpan.
     */
    function buatSandiAcak(): string {
        const charset = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        const panjang = 12;
        const acak = new Uint32Array(panjang);
        crypto.getRandomValues(acak);

        return Array.from(acak, (nilai) => charset[nilai % charset.length]).join('');
    }
</script>

<AppHead title="Pengguna" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Manajemen"
        title="Data Pengguna"
        description={tab === 'siswa'
            ? 'Daftar siswa beserta kelas dan status aktif.'
            : 'Daftar guru beserta mata pelajaran yang diampu.'}
        icon={Users}
    >
        {#snippet actions()}
            <Button
                type="button"
                onclick={bukaTambah}
                data-test="tambah-pengguna"
            >
                <Plus class="size-4" />
                Tambah {tab === 'siswa' ? 'Siswa' : 'Guru'}
            </Button>
        {/snippet}
    </PageHeader>

    <div
        class="inline-flex w-full gap-1 rounded-2xl border border-border/80 bg-card p-1.5 shadow-sm sm:w-auto"
        role="tablist"
        aria-label="Tab pengguna"
    >
        <button
            type="button"
            role="tab"
            aria-selected={tab === 'siswa'}
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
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
            class="inline-flex min-h-10 flex-1 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors sm:flex-none {tab ===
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
                class="h-11 pl-9"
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
        <div class="hidden overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-surface-2/70 text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama</th>
                        <th class="px-4 py-3 font-medium">{tab === 'siswa' ? 'NIS' : 'NIP'}</th>
                        <th class="px-4 py-3 font-medium">
                            {tab === 'siswa' ? 'Kelas' : 'Mapel diampu'}
                        </th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Aksi</th>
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
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onclick={() => bukaEdit(penggunaItem)}
                                        data-test="edit-pengguna"
                                    >
                                        <Pencil class="size-4" />
                                        Edit
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onclick={() => bukaReset(penggunaItem)}
                                        data-test="reset-pengguna"
                                    >
                                        <KeyRound class="size-4" />
                                        Reset Sandi
                                    </Button>
                                    {#if penggunaItem.id !== user?.id}
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onclick={() => (konfirmasi = penggunaItem)}
                                            data-test="toggle-pengguna"
                                        >
                                            {#if penggunaItem.is_active}
                                                <UserX class="size-4" />
                                                Nonaktifkan
                                            {:else}
                                                <UserCheck class="size-4" />
                                                Aktifkan
                                            {/if}
                                        </Button>
                                    {/if}
                                </div>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <div class="space-y-3 md:hidden">
            {#each pengguna.data as penggunaItem (penggunaItem.id)}
                <div
                    class="space-y-2 rounded-2xl border border-border/80 bg-card p-4 shadow-sm"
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
                    <div class="flex flex-wrap gap-1 border-t pt-2">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onclick={() => bukaEdit(penggunaItem)}
                        >
                            <Pencil class="size-4" />
                            Edit
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onclick={() => bukaReset(penggunaItem)}
                        >
                            <KeyRound class="size-4" />
                            Reset Sandi
                        </Button>
                        {#if penggunaItem.id !== user?.id}
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onclick={() => (konfirmasi = penggunaItem)}
                            >
                                {#if penggunaItem.is_active}
                                    <UserX class="size-4" />
                                    Nonaktifkan
                                {:else}
                                    <UserCheck class="size-4" />
                                    Aktifkan
                                {/if}
                            </Button>
                        {/if}
                    </div>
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

<Dialog bind:open={dialogTambah}>
    <DialogContent>
        <Form
            {...PenggunaController.store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => (dialogTambah = false)}
            resetOnSuccess
        >
            {#snippet children({ errors, processing })}
                <DialogTitle>Tambah {tab === 'siswa' ? 'Siswa' : 'Guru'}</DialogTitle>
                <DialogDescription>
                    Isi data {tab === 'siswa' ? 'siswa' : 'guru'} baru beserta kata sandi
                    awalnya
                </DialogDescription>
                <input type="hidden" name="role" value={tab} />
                <div class="grid gap-2">
                    <Label for="tambah-nama">Nama lengkap</Label>
                    <Input id="tambah-nama" name="name" required placeholder="Nama lengkap" />
                    <InputError message={errors.name} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-identitas">{tab === 'siswa' ? 'NIS' : 'NIP'}</Label>
                    <Input
                        id="tambah-identitas"
                        name={tab === 'siswa' ? 'nis' : 'nip'}
                        required
                        inputmode="numeric"
                        placeholder={tab === 'siswa' ? 'NIS' : 'NIP'}
                    />
                    <InputError message={tab === 'siswa' ? errors.nis : errors.nip} />
                </div>
                {#if tab === 'guru'}
                    <Label class="flex items-center gap-3">
                        <Checkbox bind:checked={waliKelas} id="tambah-wali" />
                        <span>Tandai sebagai wali kelas</span>
                    </Label>
                    {#if waliKelas}
                        <input type="hidden" name="is_wali_kelas" value="1" />
                    {/if}
                {/if}
                <div class="grid gap-2">
                    <Label for="tambah-password">Kata sandi awal</Label>
                    <PasswordInput
                        id="tambah-password"
                        name="password"
                        required
                        placeholder="Kata sandi awal"
                    />
                    <InputError message={errors.password} />
                </div>
                <div class="grid gap-2">
                    <Label for="tambah-password-confirm">Ulangi kata sandi</Label>
                    <PasswordInput
                        id="tambah-password-confirm"
                        name="password_confirmation"
                        required
                        placeholder="Ulangi kata sandi"
                    />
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
                {...PenggunaController.update.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (editing = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Edit {item.name}</DialogTitle>
                    <DialogDescription>
                        Perbarui nama, {item.nis ? 'NIS' : 'NIP'}, dan status wali kelas
                    </DialogDescription>
                    <div class="grid gap-2">
                        <Label for="edit-nama">Nama lengkap</Label>
                        <Input
                            id="edit-nama"
                            name="name"
                            required
                            value={item.name}
                            placeholder="Nama lengkap"
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-identitas">{item.nis ? 'NIS' : 'NIP'}</Label>
                        <Input
                            id="edit-identitas"
                            name={item.nis ? 'nis' : 'nip'}
                            required
                            inputmode="numeric"
                            value={item.nis ?? item.nip ?? ''}
                            placeholder={item.nis ? 'NIS' : 'NIP'}
                        />
                        <InputError message={item.nis ? errors.nis : errors.nip} />
                    </div>
                    {#if !item.nis}
                        <Label class="flex items-center gap-3">
                            <Checkbox bind:checked={waliKelas} id="edit-wali" />
                            <span>Tandai sebagai wali kelas</span>
                        </Label>
                        {#if waliKelas}
                            <input type="hidden" name="is_wali_kelas" value="1" />
                        {/if}
                    {/if}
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

{#if konfirmasi}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                konfirmasi = null;
            }
        }}
    >
        <DialogContent>
            {@const item = konfirmasi}
            <Form
                {...PenggunaController.toggleActive.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (konfirmasi = null)}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>
                        {item.is_active ? 'Nonaktifkan' : 'Aktifkan'} pengguna
                    </DialogTitle>
                    <DialogDescription>
                        {#if item.is_active}
                            {item.name} tidak bisa login sampai diaktifkan kembali. Riwayat
                            absensi tetap tersimpan.
                        {:else}
                            {item.name} akan bisa login kembali.
                        {/if}
                    </DialogDescription>
                    <InputError message={errors.aktivasi} />
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (konfirmasi = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing} data-test="konfirmasi-toggle">
                            {item.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}

{#if resetTarget}
    <Dialog
        open={true}
        onOpenChange={(value) => {
            if (!value) {
                resetTarget = null;
            }
        }}
    >
        <DialogContent>
            {@const item = resetTarget}
            <Form
                {...PenggunaController.resetPassword.form(item.id)}
                options={{ preserveScroll: true }}
                onSuccess={() => (resetTarget = null)}
                resetOnSuccess
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Reset kata sandi</DialogTitle>
                    <DialogDescription>
                        {item.name} akan login dengan kata sandi baru. Kata sandi lama tidak
                        berlaku lagi.
                    </DialogDescription>
                    <div class="grid gap-2">
                        <Label for="reset-sandi">Kata sandi baru</Label>
                        <PasswordInput
                            id="reset-sandi"
                            name="password"
                            required
                            value={resetSandi}
                            oninput={(event) =>
                                (resetSandi = event.currentTarget.value)}
                            placeholder="Kata sandi baru"
                        />
                        <InputError message={errors.password} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="reset-sandi-confirm">Ulangi kata sandi baru</Label>
                        <PasswordInput
                            id="reset-sandi-confirm"
                            name="password_confirmation"
                            required
                            value={resetSandi}
                            oninput={(event) =>
                                (resetSandi = event.currentTarget.value)}
                            placeholder="Ulangi kata sandi baru"
                        />
                    </div>
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onclick={() => (resetSandi = buatSandiAcak())}
                            data-test="generate-sandi"
                        >
                            <KeyRound class="size-4" />
                            Generate acak
                        </Button>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="outline" onclick={() => (resetTarget = null)}>
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>Simpan kata sandi</Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
