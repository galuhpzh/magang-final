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
    import { Form } from '@inertiajs/svelte';
    import Pencil from '@lucide/svelte/icons/pencil';
    import AppHead from '@/components/AppHead.svelte';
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
    import OperasionalController from '@/actions/App/Http/Controllers/Admin/OperasionalController';

    type KelasItem = {
        id: number;
        nama: string;
        jam_masuk_default: string | null;
        jam_pulang_default: string | null;
    };

    let {
        pengaturan,
        kelas,
    }: {
        pengaturan: { jam_masuk_default: string; jam_pulang_default: string };
        kelas: KelasItem[];
    } = $props();

    let editing = $state<KelasItem | null>(null);
    let form = $state({ jam_masuk_default: '', jam_pulang_default: '' });

    function jamSingkat(waktu: string | null): string | null {
        return waktu === null ? null : waktu.slice(0, 5);
    }

    function bukaEdit(item: KelasItem) {
        form = {
            jam_masuk_default: jamSingkat(item.jam_masuk_default) ?? '',
            jam_pulang_default: jamSingkat(item.jam_pulang_default) ?? '',
        };
        editing = item;
    }
</script>

<AppHead title="Operasional Sekolah" />

<h1 class="sr-only">Operasional Sekolah</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title="Jam Default Sekolah"
        description="Jam masuk/pulang global; kelas boleh memakai jam khusus"
    />

    <section class="max-w-md space-y-4 rounded-lg border bg-card p-4">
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
</div>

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
