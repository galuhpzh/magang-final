<script module lang="ts">
    import { scan } from '@/routes/guru';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Scan QR',
                href: scan(),
            },
        ],
    };
</script>

<script lang="ts">
    import { onMount } from 'svelte';
    import { useHttp } from '@inertiajs/svelte';
    import { BrowserQRCodeReader, type IScannerControls } from '@zxing/browser';
    import { toast } from 'svelte-sonner';
    import Camera from '@lucide/svelte/icons/camera';
    import CameraOff from '@lucide/svelte/icons/camera-off';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import CircleAlert from '@lucide/svelte/icons/circle-alert';
    import Clock from '@lucide/svelte/icons/clock';
    import LoaderCircle from '@lucide/svelte/icons/loader-circle';
    import ScanLine from '@lucide/svelte/icons/scan-line';
    import Keyboard from '@lucide/svelte/icons/keyboard';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import Heading from '@/components/Heading.svelte';
    import StatusBadge from '@/components/StatusBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import ScanController from '@/actions/App/Http/Controllers/Guru/ScanController';
    import type { StatusAbsensi } from '@/types/absensi';

    type JadwalItem = {
        id: number;
        mapel: string;
        kelas: string;
        jam_mulai: string;
        jam_selesai: string;
        jumlah_discan: number;
    };

    type HasilScan = {
        status: 'success' | 'expired' | 'used' | 'duplicate' | 'invalid';
        berhasil: boolean;
        pesan: string;
        siswa: { id: number; nama: string; nis: string | null } | null;
        jadwal: { id: number; mapel: string; kelas: string } | null;
        status_absensi: StatusAbsensi | null;
        waktu_scan: string | null;
        jumlah_hari_ini: number;
    };

    let {
        jadwal,
        total_hari_ini,
        toleransi_menit,
    }: {
        jadwal: JadwalItem[];
        total_hari_ini: number;
        toleransi_menit: number;
    } = $props();

    const http = useHttp({ token: '' });
    const JEDA_TOKEN_MS = 4000;

    let videoEl: HTMLVideoElement | undefined = $state();
    let controls: IScannerControls | null = null;
    let kameraAktif = $state(false);
    let kameraError = $state<string | null>(null);
    let memproses = $state(false);
    let tokenManual = $state('');
    let hasilTerakhir = $state<HasilScan | null>(null);
    // svelte-ignore state_referenced_locally
    let daftarJadwal = $state<JadwalItem[]>(jadwal.map((item) => ({ ...item })));
    // svelte-ignore state_referenced_locally
    let total = $state(total_hari_ini);
    let tokenTerakhir = '';
    let waktuTokenTerakhir = 0;
    let dibongkar = false;

    let terpilih = $derived(
        hasilTerakhir?.jadwal
            ? daftarJadwal.find((item) => item.id === hasilTerakhir?.jadwal?.id)
            : null,
    );

    async function mulaiKamera() {
        if (!videoEl || kameraAktif) {
            return;
        }

        kameraError = null;

        try {
            const reader = new BrowserQRCodeReader();
            const hasil = await reader.decodeFromVideoDevice(
                undefined,
                videoEl,
                (result) => {
                    if (result) {
                        prosesToken(result.getText());
                    }
                },
            );

            if (dibongkar) {
                hasil.stop();

                return;
            }

            controls = hasil;
            kameraAktif = true;
        } catch {
            kameraAktif = false;
            kameraError =
                'Kamera tidak bisa diakses. Izinkan akses kamera atau gunakan input token manual.';
        }
    }

    function hentikanKamera() {
        controls?.stop();
        controls = null;
        kameraAktif = false;

        if (videoEl) {
            videoEl.srcObject = null;
        }
    }

    function prosesToken(nilai: string, manual = false) {
        const token = nilai.trim();
        const sekarang = Date.now();

        if (!token || memproses) {
            return;
        }

        if (token === tokenTerakhir && sekarang - waktuTokenTerakhir < JEDA_TOKEN_MS) {
            return;
        }

        tokenTerakhir = token;
        waktuTokenTerakhir = sekarang;
        memproses = true;
        http.token = token;

        http.post(ScanController.store.url(), {
            onSuccess: (response) => {
                const hasil = response as unknown as HasilScan;
                tanganiHasil(hasil);

                if (manual && hasil.berhasil) {
                    tokenManual = '';
                }
            },
            onError: (errors) => {
                const pesan = Object.values(errors)[0] ?? 'Token tidak valid.';
                toast.error(String(pesan), { duration: 4000 });
            },
        }).finally(() => {
            memproses = false;
        });
    }

    function tanganiHasil(hasil: HasilScan) {
        hasilTerakhir = hasil;
        total = hasil.jumlah_hari_ini;

        if (hasil.berhasil && hasil.jadwal) {
            const item = daftarJadwal.find((jadwalItem) => jadwalItem.id === hasil.jadwal?.id);

            if (item) {
                item.jumlah_discan += 1;
            }

            toast.success(hasil.pesan, { duration: 3000 });

            return;
        }

        toast.error(hasil.pesan, { duration: 4000 });
    }

    function kirimManual(event: SubmitEvent) {
        event.preventDefault();
        prosesToken(tokenManual, true);
    }

    onMount(() => {
        return () => {
            dibongkar = true;
            hentikanKamera();
        };
    });
</script>

<AppHead title="Scan QR" />

<h1 class="sr-only">Scan QR</h1>

<div class="space-y-6">
    <Heading
        variant="small"
        title="Scan QR Absensi"
        description="Arahkan kamera ke QR siswa, atau masukkan token secara manual"
    />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,480px)_minmax(0,1fr)]">
        <section class="space-y-3">
            <div
                class="relative aspect-3/4 overflow-hidden rounded-xl border bg-foreground"
                data-test="viewfinder"
            >
                <video
                    bind:this={videoEl}
                    class="h-full w-full object-cover {kameraAktif ? '' : 'opacity-0'}"
                    muted
                    playsinline
                ></video>

                <div
                    class="pointer-events-none absolute inset-0 flex items-center justify-center"
                >
                    <div class="relative size-56 sm:size-64">
                        <span
                            class="absolute -top-0.5 -left-0.5 size-9 rounded-tl-xl border-t-4 border-l-4 border-background"
                        ></span>
                        <span
                            class="absolute -top-0.5 -right-0.5 size-9 rounded-tr-xl border-t-4 border-r-4 border-background"
                        ></span>
                        <span
                            class="absolute -bottom-0.5 -left-0.5 size-9 rounded-bl-xl border-b-4 border-l-4 border-background"
                        ></span>
                        <span
                            class="absolute -right-0.5 -bottom-0.5 size-9 rounded-br-xl border-r-4 border-b-4 border-background"
                        ></span>
                    </div>
                </div>

                {#if !kameraAktif}
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center gap-3 px-6 text-center text-background"
                    >
                        <span
                            class="flex size-14 items-center justify-center rounded-full bg-background/10"
                        >
                            <ScanLine class="size-7" />
                        </span>
                        <p class="font-medium">Kamera belum aktif</p>
                        <p class="text-sm text-background/70">
                            Aktifkan kamera untuk mulai memindai QR siswa
                        </p>
                    </div>
                {/if}

                {#if memproses}
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-foreground/70 text-background"
                    >
                        <LoaderCircle class="size-8 animate-spin" />
                        <p class="text-sm font-medium">Memproses token…</p>
                    </div>
                {/if}
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                {#if kameraAktif}
                    <Button variant="outline" onclick={hentikanKamera} class="w-full">
                        <CameraOff class="size-4" />
                        Matikan kamera
                    </Button>
                {:else}
                    <Button onclick={mulaiKamera} class="w-full" data-test="aktifkan-kamera">
                        <Camera class="size-4" />
                        Aktifkan kamera
                    </Button>
                {/if}
            </div>

            {#if kameraError}
                <p class="rounded-md bg-error-soft px-3 py-2 text-sm text-error">
                    {kameraError}
                </p>
            {/if}
        </section>

        <aside class="space-y-4">
            <section class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Siswa discan hari ini</p>
                    <p class="mt-1 text-3xl font-semibold tabular-nums" data-test="total-scan">
                        {total}
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Batas terlambat</p>
                    <p class="mt-1 font-semibold">
                        {toleransi_menit} menit setelah jam mulai
                    </p>
                </div>
            </section>

            {#if hasilTerakhir}
                <section
                    class="rounded-xl border p-4 {hasilTerakhir.berhasil
                        ? 'border-success/30 bg-success-soft'
                        : 'border-error/30 bg-error-soft'}"
                    data-test="hasil-scan"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-full {hasilTerakhir.berhasil
                                ? 'bg-surface text-success'
                                : 'bg-surface text-error'}"
                        >
                            {#if hasilTerakhir.status === 'success'}
                                <CheckCircle2 class="size-5" />
                            {:else if hasilTerakhir.status === 'expired'}
                                <Clock class="size-5" />
                            {:else}
                                <CircleAlert class="size-5" />
                            {/if}
                        </span>

                        <div class="min-w-0 space-y-1">
                            <p class="font-semibold">
                                {hasilTerakhir.siswa?.nama ?? 'Token tidak dikenali'}
                            </p>
                            <p class="text-sm text-muted-foreground">{hasilTerakhir.pesan}</p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                {#if hasilTerakhir.status_absensi}
                                    <StatusBadge status={hasilTerakhir.status_absensi} />
                                {/if}
                                {#if hasilTerakhir.jadwal}
                                    <span class="text-xs text-muted-foreground">
                                        {hasilTerakhir.jadwal.mapel} ·
                                        {hasilTerakhir.jadwal.kelas}
                                    </span>
                                {/if}
                                {#if hasilTerakhir.waktu_scan}
                                    <span class="font-mono text-xs text-muted-foreground">
                                        {hasilTerakhir.waktu_scan}
                                    </span>
                                {/if}
                            </div>
                        </div>
                    </div>
                </section>
            {/if}

            <section class="rounded-xl border bg-card p-4">
                <div class="mb-3 flex items-center gap-2">
                    <Keyboard class="size-4 text-muted-foreground" />
                    <h2 class="text-sm font-medium">Input token manual</h2>
                </div>
                <form class="flex flex-col gap-2 sm:flex-row" onsubmit={kirimManual}>
                    <Input
                        bind:value={tokenManual}
                        placeholder="Tempel token dari siswa"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        data-test="token-manual"
                    />
                    <Button
                        type="submit"
                        disabled={memproses || tokenManual.trim() === ''}
                        class="shrink-0"
                    >
                        {#if memproses}
                            <LoaderCircle class="size-4 animate-spin" />
                        {:else}
                            <ScanLine class="size-4" />
                        {/if}
                        Proses
                    </Button>
                </form>
            </section>

            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground">Jadwal Anda hari ini</h2>

                {#if daftarJadwal.length === 0}
                    <EmptyState
                        icon={ScanLine}
                        title="Tidak ada jadwal mengajar hari ini"
                        description="Token tetap bisa diproses jika memang untuk jadwal Anda"
                    />
                {:else}
                    <div class="grid gap-2">
                        {#each daftarJadwal as item (item.id)}
                            <article
                                class="flex items-center justify-between gap-3 rounded-lg border bg-card px-4 py-3"
                                class:border-accent={terpilih?.id === item.id}
                                class:bg-accent-soft={terpilih?.id === item.id}
                                data-test="jadwal-guru"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">{item.mapel}</p>
                                    <p class="truncate text-sm text-muted-foreground">
                                        {item.kelas} · {item.jam_mulai}–{item.jam_selesai}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-sm bg-surface-2 px-2 py-1 text-xs font-medium text-muted-foreground"
                                >
                                    {item.jumlah_discan} siswa
                                </span>
                            </article>
                        {/each}
                    </div>
                {/if}
            </section>
        </aside>
    </div>
</div>
