<script module lang="ts">
    import { siswa as siswaRoute } from '@/routes/guru';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Kelola Siswa',
                href: siswaRoute(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import CalendarDays from '@lucide/svelte/icons/calendar-days';
    import CircleDashed from '@lucide/svelte/icons/circle-dashed';
    import ClipboardList from '@lucide/svelte/icons/clipboard-list';
    import Pencil from '@lucide/svelte/icons/pencil';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import SectionCard from '@/components/SectionCard.svelte';
    import InputError from '@/components/InputError.svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';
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
    import KelolaSiswaController from '@/actions/App/Http/Controllers/Guru/KelolaSiswaController';
    import type { StatusAbsensi } from '@/types/absensi';

    type KelasItem = {
        id: number;
        nama: string;
    };

    type JadwalItem = {
        id: number;
        mapel: string;
        jam_mulai: string;
        jam_selesai: string;
    };

    type SiswaItem = {
        id: number;
        nama: string;
        nis: string | null;
        status: StatusAbsensi | null;
        keterangan: string | null;
        metode: 'qr' | 'manual' | null;
        waktu_scan: string | null;
        diubah_oleh: string | null;
    };

    let {
        kelas,
        jadwal,
        filters,
        terpilih,
        siswa,
        tanggal,
    }: {
        kelas: KelasItem[];
        jadwal: JadwalItem[];
        filters: { kelas: number | null; jadwal: number | null };
        terpilih: {
            id: number;
            mapel: string;
            kelas: string;
            jam_mulai: string;
            jam_selesai: string;
        } | null;
        siswa: SiswaItem[];
        tanggal: string;
    } = $props();

    const pilihanStatus: { value: StatusAbsensi; label: string }[] = [
        { value: 'hadir', label: 'Hadir' },
        { value: 'terlambat', label: 'Terlambat' },
        { value: 'izin', label: 'Izin' },
        { value: 'sakit', label: 'Sakit' },
        { value: 'alpa', label: 'Alpa' },
    ];

    let dialogUbah = $state(false);
    let pilih = $state<SiswaItem | null>(null);

    function gantiKelas(event: Event) {
        const nilai = (event.currentTarget as HTMLSelectElement).value;

        router.get(
            KelolaSiswaController.index.url({
                query: nilai === '' ? {} : { kelas: Number(nilai) },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function gantiJadwal(event: Event) {
        const nilai = (event.currentTarget as HTMLSelectElement).value;

        router.get(
            KelolaSiswaController.index.url({
                query: {
                    kelas: filters.kelas ?? undefined,
                    jadwal: nilai === '' ? undefined : Number(nilai),
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    }

    function bukaUbah(item: SiswaItem) {
        pilih = item;
        dialogUbah = true;
    }
</script>

<AppHead title="Kelola Siswa" />

<div class="space-y-5">
    <PageHeader
        eyebrow="Kehadiran"
        title="Kelola Status Siswa"
        description="Perbarui kehadiran siswa untuk jadwal yang Anda ampu atau kelas yang Anda walikan."
        icon={Users}
    >
        {#snippet actions()}
            <span
                class="inline-flex items-center gap-2 rounded-full border border-border/80 bg-card px-3 py-1.5 text-xs font-semibold text-muted-foreground shadow-sm"
            >
                <CalendarDays class="size-3.5 text-primary" />
                {tanggal}
            </span>
        {/snippet}
    </PageHeader>

    {#if kelas.length === 0}
        <EmptyState
            icon={CalendarDays}
            title="Tidak ada jadwal hari ini"
            description="Jadwal mengajar atau kelas yang Anda walikan tidak memiliki sesi pada hari ini."
        />
    {:else}
        <SectionCard
            title="Filter kelas dan jadwal"
            description="Pilih kelas dan sesi jadwal yang ingin dikelola."
        >
        <div
            class="grid gap-3 sm:grid-cols-2"
            aria-label="Filter kelas dan jadwal"
        >
            <div class="grid gap-2">
                <Label for="filter-kelas">Kelas</Label>
                <select
                    id="filter-kelas"
                    class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                    value={filters.kelas ?? ''}
                    onchange={gantiKelas}
                    data-test="filter-kelas"
                >
                    {#each kelas as item (item.id)}
                        <option value={item.id}>{item.nama}</option>
                    {/each}
                </select>
            </div>

            <div class="grid gap-2">
                <Label for="filter-jadwal">Jadwal</Label>
                <select
                    id="filter-jadwal"
                    class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                    value={filters.jadwal ?? ''}
                    onchange={gantiJadwal}
                    disabled={jadwal.length === 0}
                    data-test="filter-jadwal"
                >
                    {#each jadwal as item (item.id)}
                        <option value={item.id}>
                            {item.mapel} · {item.jam_mulai}–{item.jam_selesai}
                        </option>
                    {/each}
                </select>
            </div>
        </div>
        </SectionCard>

        {#if terpilih}
            <section class="rounded-2xl border border-border/80 bg-card p-4 shadow-card">
                <div class="flex items-start gap-3">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-accent-soft text-primary"
                    >
                        <ClipboardList class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="font-semibold">{terpilih.mapel}</p>
                        <p class="text-sm text-muted-foreground">
                            {terpilih.kelas} · {terpilih.jam_mulai}–{terpilih.jam_selesai}
                        </p>
                    </div>
                    <span
                        class="ml-auto shrink-0 rounded-full bg-surface-2 px-2.5 py-1 text-xs font-semibold text-muted-foreground"
                    >
                        {siswa.length} siswa
                    </span>
                </div>
            </section>

            {#if siswa.length === 0}
                <EmptyState
                    icon={Users}
                    title="Belum ada siswa di kelas ini"
                    description="Data siswa akan tampil setelah admin menambahkan anggota kelas."
                />
            {:else}
                <section class="hidden overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card md:block">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-surface-2/70 text-left text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th class="px-4 py-3 font-medium">NIS</th>
                                <th class="px-4 py-3 font-medium">Nama</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Keterangan</th>
                                <th class="px-4 py-3 font-medium">Sumber</th>
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            {#each siswa as item (item.id)}
                                <tr data-test="baris-siswa">
                                    <td class="px-4 py-3 font-mono text-xs text-muted-foreground">
                                        {item.nis ?? '—'}
                                    </td>
                                    <td class="px-4 py-3 font-medium">{item.nama}</td>
                                    <td class="px-4 py-3">
                                        {#if item.status}
                                            <StatusBadge status={item.status} />
                                        {:else}
                                            <span
                                                class="inline-flex h-6 items-center gap-1 rounded-sm bg-surface-2 px-2 text-xs font-medium text-muted-foreground"
                                            >
                                                <CircleDashed class="size-3" />
                                                Belum tercatat
                                            </span>
                                        {/if}
                                    </td>
                                    <td class="max-w-56 px-4 py-3 text-muted-foreground">
                                        {item.keterangan ?? '—'}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-muted-foreground">
                                        {#if item.metode === 'manual'}
                                            Manual{item.diubah_oleh ? ` · ${item.diubah_oleh}` : ''}
                                        {:else if item.metode === 'qr'}
                                            QR{item.waktu_scan ? ` · ${item.waktu_scan}` : ''}
                                        {:else}
                                            —
                                        {/if}
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onclick={() => bukaUbah(item)}
                                            data-test="ubah-status"
                                        >
                                            <Pencil class="size-4" />
                                            Ubah
                                        </Button>
                                    </td>
                                </tr>
                            {/each}
                        </tbody>
                    </table>
                </section>

                <div class="grid gap-3 md:hidden">
                    {#each siswa as item (item.id)}
                        <article
                            class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm"
                            data-test="kartu-siswa"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium">{item.nama}</p>
                                    <p class="font-mono text-xs text-muted-foreground">
                                        {item.nis ?? '—'}
                                    </p>
                                </div>
                                {#if item.status}
                                    <StatusBadge status={item.status} />
                                {:else}
                                    <span
                                        class="inline-flex h-6 items-center gap-1 rounded-sm bg-surface-2 px-2 text-xs font-medium text-muted-foreground"
                                    >
                                        <CircleDashed class="size-3" />
                                        Belum tercatat
                                    </span>
                                {/if}
                            </div>

                            {#if item.keterangan}
                                <p class="mt-3 text-sm text-muted-foreground">
                                    {item.keterangan}
                                </p>
                            {/if}

                            <div
                                class="mt-3 flex items-center justify-between gap-3 border-t pt-3"
                            >
                                <span class="text-xs text-muted-foreground">
                                    {#if item.metode === 'manual'}
                                        Manual{item.diubah_oleh ? ` · ${item.diubah_oleh}` : ''}
                                    {:else if item.metode === 'qr'}
                                        QR{item.waktu_scan ? ` · ${item.waktu_scan}` : ''}
                                    {:else}
                                        Belum ada absensi
                                    {/if}
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onclick={() => bukaUbah(item)}
                                >
                                    <Pencil class="size-4" />
                                    Ubah
                                </Button>
                            </div>
                        </article>
                    {/each}
                </div>
            {/if}
        {/if}
    {/if}
</div>

{#if pilih && terpilih}
    <Dialog bind:open={dialogUbah}>
        <DialogContent>
            <Form
                {...KelolaSiswaController.update.form({
                    jadwal: terpilih.id,
                    siswa: pilih.id,
                })}
                options={{ preserveScroll: true }}
                onSuccess={() => {
                    dialogUbah = false;
                    pilih = null;
                }}
            >
                {#snippet children({ errors, processing })}
                    <DialogTitle>Ubah Status Siswa</DialogTitle>
                    <DialogDescription>
                        {pilih?.nama ?? ''} · {terpilih.mapel} · {terpilih.kelas}
                    </DialogDescription>

                    <div class="grid gap-2">
                        <Label for="ubah-status">Status</Label>
                        <select
                            id="ubah-status"
                            name="status"
                            class="h-11 w-full rounded-lg border border-input bg-card px-3 text-sm"
                            value={pilih?.status ?? 'hadir'}
                            required
                            data-test="input-status"
                        >
                            {#each pilihanStatus as opsi (opsi.value)}
                                <option value={opsi.value}>{opsi.label}</option>
                            {/each}
                        </select>
                        <InputError message={errors.status} />
                    </div>

                    <div class="grid gap-2">
                        <Label for="ubah-keterangan">Keterangan (opsional)</Label>
                        <Input
                            id="ubah-keterangan"
                            name="keterangan"
                            maxlength={255}
                            value={pilih?.keterangan ?? ''}
                            placeholder="Mis. surat dokter, acara keluarga"
                            data-test="input-keterangan"
                        />
                        <InputError message={errors.keterangan} />
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => (dialogUbah = false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={processing}>Simpan</Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
