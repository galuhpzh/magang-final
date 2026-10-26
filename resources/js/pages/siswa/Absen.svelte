<script module lang="ts">
    import { absen } from '@/routes/siswa';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Absen',
                href: absen(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import Clock from '@lucide/svelte/icons/clock';
    import CalendarClock from '@lucide/svelte/icons/calendar-clock';
    import RefreshCw from '@lucide/svelte/icons/refresh-cw';
    import TimerOff from '@lucide/svelte/icons/timer-off';
    import QRCode from 'qrcode';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Skeleton } from '@/components/ui/skeleton';
    import AbsenController from '@/actions/App/Http/Controllers/Siswa/AbsenController';
    import { status as statusRoute } from '@/actions/App/Http/Controllers/Siswa/AbsenController';
    import { absen as absenUrl } from '@/routes/siswa';

    type JadwalItem = {
        id: number;
        mapel: { kode: string; nama: string };
        guru: string;
        jam_mulai: string;
        jam_selesai: string;
    };

    type AbsensiStatus = {
        status: 'belum' | 'menunggu' | 'berhasil' | 'kedaluwarsa';
        token: string | null;
        kedaluwarsa_pada: string | null;
        sisa_detik: number;
        waktu_scan: string | null;
    };

    let {
        jadwal,
        terpilih,
        absensi,
        masa_berlaku,
    }: {
        jadwal: JadwalItem[];
        terpilih: number | null;
        absensi: AbsensiStatus | null;
        masa_berlaku: number;
    } = $props();

    let status = $state<AbsensiStatus['status']>('belum');
    let token = $state<string | null>(null);
    let sisa = $state(0);
    let waktuScan = $state<string | null>(null);
    let deadline = $state(0);
    let qrSvg = $state('');
    let qrError = $state<string | null>(null);
    let meminta = $state(false);

    const keliling = 2 * Math.PI * 74;

    let rasio = $derived(masa_berlaku > 0 ? Math.max(0, Math.min(1, sisa / masa_berlaku)) : 0);
    let harusPolling = $derived(terpilih !== null && status !== 'berhasil');

    function pilihJadwal(id: number) {
        router.get(absenUrl({ query: { jadwal: id } }), {}, { preserveScroll: true });
    }

    function mintaToken() {
        if (terpilih === null || meminta) {
            return;
        }

        meminta = true;
        router.post(
            AbsenController.storeToken.url(),
            { jadwal_id: terpilih },
            {
                preserveScroll: true,
                preserveState: true,
                onFinish: () => {
                    meminta = false;
                },
            },
        );
    }

    $effect(() => {
        status = absensi?.status ?? 'belum';
        token = absensi?.token ?? null;
        sisa = absensi?.sisa_detik ?? 0;
        waktuScan = absensi?.waktu_scan ?? null;
        qrError = null;
        deadline = absensi?.kedaluwarsa_pada
            ? new Date(absensi.kedaluwarsa_pada).getTime()
            : 0;
    });

    $effect(() => {
        const id = setInterval(() => {
            if (deadline > 0) {
                sisa = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            }
        }, 1000);

        return () => clearInterval(id);
    });

    $effect(() => {
        if (terpilih === null) {
            return;
        }

        if ((status === 'belum' || status === 'kedaluwarsa') && !meminta) {
            const id = setTimeout(mintaToken, status === 'kedaluwarsa' ? 800 : 0);

            return () => clearTimeout(id);
        }
    });

    $effect(() => {
        if (!harusPolling || terpilih === null) {
            return;
        }

        const id = setInterval(async () => {
            try {
                const respons = await fetch(statusRoute(terpilih).url, {
                    headers: { Accept: 'application/json' },
                });

                if (!respons.ok) {
                    return;
                }

                const data = (await respons.json()) as AbsensiStatus;

                status = data.status;
                token = data.token;
                sisa = data.sisa_detik;
                waktuScan = data.waktu_scan;
                deadline = data.kedaluwarsa_pada
                    ? new Date(data.kedaluwarsa_pada).getTime()
                    : 0;
            } catch {
                // Biarkan percobaan berikutnya mencoba lagi.
            }
        }, 2000);

        return () => clearInterval(id);
    });

    $effect(() => {
        if (!token || status !== 'menunggu') {
            qrSvg = '';

            return;
        }

        let batal = false;

        QRCode.toString(token, {
            type: 'svg',
            margin: 2,
            width: 512,
            color: {
                dark: '#000000',
                light: '#ffffff',
            },
            errorCorrectionLevel: 'M',
        })
            .then((svg) => {
                if (!batal) {
                    qrSvg = svg;
                }
            })
            .catch(() => {
                if (!batal) {
                    qrError = 'Gagal membuat gambar QR. Coba muat ulang.';
                }
            });

        return () => {
            batal = true;
        };
    });
</script>

<AppHead title="Absen" />

<div class="mx-auto w-full max-w-2xl space-y-5">
    <PageHeader
        eyebrow="Kehadiran"
        title="Absen Mata Pelajaran"
        description="Pilih mata pelajaran yang sedang berlangsung, lalu tunjukkan QR ke guru."
        icon={ClipboardCheck}
    />

    {#if jadwal.length === 0}
        <EmptyState
            icon={ClipboardCheck}
            title="Belum ada mata pelajaran aktif"
            description="QR absensi bisa dibuat saat jam pelajaran berlangsung. Coba kembali beberapa saat lagi."
        />
    {:else}
        <section class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold">Mata pelajaran aktif</h2>
                <span
                    class="rounded-full bg-surface-2 px-2.5 py-1 text-[11px] font-semibold text-muted-foreground"
                >
                    {jadwal.length} jadwal
                </span>
            </div>
            <div class="grid gap-2.5">
                {#each jadwal as item (item.id)}
                    {@const dipilih = terpilih === item.id}
                    <button
                        type="button"
                        class="group flex items-center gap-3 rounded-2xl border bg-card p-3.5 text-left shadow-sm transition-all duration-200 {dipilih
                            ? 'border-primary/30 bg-accent-soft ring-2 ring-primary/15'
                            : 'border-border/80 hover:border-primary/20 hover:bg-surface-2/40'}"
                        onclick={() => pilihJadwal(item.id)}
                        aria-pressed={dipilih}
                        data-test="jadwal-aktif"
                    >
                        <span
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl {dipilih
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-accent-soft text-primary'}"
                        >
                            <CalendarClock class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold">
                                {item.mapel.nama}
                            </span>
                            <span class="block truncate text-xs text-muted-foreground">
                                {item.guru}
                            </span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span
                                class="block rounded-md bg-surface-2 px-2 py-0.5 font-mono text-[11px] font-medium text-muted-foreground"
                            >
                                {item.jam_mulai}–{item.jam_selesai}
                            </span>
                            {#if dipilih}
                                <span
                                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-primary"
                                >
                                    <span
                                        class="size-1.5 rounded-full bg-success"
                                    ></span>
                                    Dipilih
                                </span>
                            {/if}
                        </span>
                    </button>
                {/each}
            </div>
        </section>

        {#if terpilih !== null}
            <section
                class="relative overflow-hidden rounded-3xl border border-border/80 bg-card p-5 shadow-card sm:p-7"
                data-test="kartu-qr"
            >
                <div
                    class="pointer-events-none absolute -top-16 -right-16 size-48 rounded-full bg-accent-soft/70 blur-2xl"
                ></div>

                {#if status === 'berhasil'}
                    <div
                        class="relative flex flex-col items-center gap-3 py-10 text-center"
                    >
                        <span
                            class="flex size-16 items-center justify-center rounded-full bg-success-soft text-success ring-8 ring-success-soft/50"
                        >
                            <CheckCircle2 class="size-9" />
                        </span>
                        <p class="text-lg font-semibold text-success">
                            Absensi berhasil
                        </p>
                        <p class="max-w-xs text-sm text-muted-foreground">
                            {waktuScan
                                ? `Tercatat pukul ${waktuScan}`
                                : 'Kehadiran Anda sudah dicatat guru'}
                        </p>
                    </div>
                {:else if qrError}
                    <div
                        class="relative flex flex-col items-center gap-3 py-10 text-center"
                    >
                        <p class="text-sm text-error">{qrError}</p>
                        <button
                            type="button"
                            class="inline-flex min-h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition-colors hover:bg-surface-2"
                            onclick={() => {
                                qrError = null;
                                router.reload({ only: ['absensi'] });
                            }}
                            data-test="retry-qr"
                        >
                            <RefreshCw class="size-4" />
                            Coba lagi
                        </button>
                    </div>
                {:else if qrSvg}
                    <div class="relative flex flex-col items-center gap-5">
                        <div class="text-center">
                            <p
                                class="text-xs font-semibold tracking-[0.14em] text-muted-foreground uppercase"
                            >
                                Tunjukkan ke guru
                            </p>
                            <p class="mt-1 text-sm font-medium">
                                QR berlaku sekali pindai
                            </p>
                        </div>

                        <div class="relative w-full max-w-[19rem]">
                            <svg
                                class="pointer-events-none absolute inset-0 size-full -rotate-90"
                                viewBox="0 0 160 160"
                                aria-hidden="true"
                            >
                                <circle
                                    cx="80"
                                    cy="80"
                                    r="74"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3"
                                    class="text-border"
                                />
                                <circle
                                    cx="80"
                                    cy="80"
                                    r="74"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3"
                                    stroke-linecap="round"
                                    stroke-dasharray={keliling}
                                    stroke-dashoffset={keliling * (1 - rasio)}
                                    class={sisa <= 10
                                        ? 'text-warning'
                                        : 'text-accent'}
                                    style="transition: stroke-dashoffset 1s linear;"
                                />
                            </svg>

                            <div
                                class="relative m-auto aspect-square w-[86%] rounded-2xl bg-white p-3 shadow-lg ring-1 ring-black/5 [&>svg]:block [&>svg]:size-full"
                                data-test="qr-code"
                            >
                                {@html qrSvg}
                            </div>
                        </div>

                        <div
                            class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-semibold {sisa <=
                            10
                                ? 'bg-error-soft text-error'
                                : 'bg-warning-soft text-warning'}"
                            data-test="badge-menunggu"
                        >
                            <Clock class="size-4" />
                            Menunggu discan · {sisa} detik
                        </div>

                        <p
                            class="max-w-xs text-center text-xs leading-relaxed text-muted-foreground"
                        >
                            QR diperbarui otomatis setiap {masa_berlaku} detik
                            selama halaman ini terbuka.
                        </p>
                    </div>
                {:else}
                    <div
                        class="relative flex flex-col items-center gap-3 py-10 text-center"
                    >
                        <Skeleton class="size-56 rounded-2xl" />
                        <p class="text-sm text-muted-foreground">
                            Menyiapkan QR…
                        </p>
                    </div>
                {/if}
            </section>
        {/if}
    {/if}
</div>
