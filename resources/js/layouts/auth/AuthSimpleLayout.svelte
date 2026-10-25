<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import CheckCircle2 from '@lucide/svelte/icons/check-circle-2';
    import QrCode from '@lucide/svelte/icons/qr-code';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import Smartphone from '@lucide/svelte/icons/smartphone';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { home } from '@/routes';

    let {
        title = '',
        description = '',
        children,
    }: {
        title?: string;
        description?: string;
        children?: Snippet;
    } = $props();

    const features = [
        {
            icon: QrCode,
            title: 'Absen sekali pindai',
            description: 'Token QR berlaku 60 detik dan hanya bisa dipakai sekali.',
        },
        {
            icon: Smartphone,
            title: 'Nyaman di ponsel',
            description: 'Tampilan ringkas untuk siswa, guru, dan admin.',
        },
        {
            icon: ShieldCheck,
            title: 'Data absensi aman',
            description: 'Setiap percobaan scan tercatat dan tidak bisa diubah.',
        },
    ];
</script>

<div class="grid min-h-svh bg-background lg:grid-cols-[1.05fr_1fr]">
    <aside
        class="bg-brand-gradient relative hidden overflow-hidden p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14"
    >
        <div
            class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full bg-white/10 blur-2xl"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-32 -left-20 size-96 rounded-full bg-white/10 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute top-1/3 right-1/4 size-40 rounded-full border border-white/15"
        ></div>

        <div class="relative flex items-center gap-3">
            <div
                class="flex size-12 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg"
            >
                <AppLogoIcon class="size-full" />
            </div>
            <div>
                <p class="text-sm font-semibold tracking-tight">
                    SMK YPM-12 Tuban
                </p>
                <p class="text-xs text-white/70">SIAKAD Absensi QR</p>
            </div>
        </div>

        <div class="relative max-w-md space-y-8">
            <div class="space-y-3">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide"
                >
                    <CheckCircle2 class="size-3.5" />
                    Kehadiran lebih tertib
                </span>
                <h2 class="text-3xl leading-tight font-semibold tracking-tight xl:text-4xl">
                    Absensi sekolah yang cepat, akurat, dan transparan.
                </h2>
                <p class="text-sm leading-relaxed text-white/75">
                    Pindai QR dari guru, pantau rekap kehadiran, dan kelola data
                    akademik dalam satu tempat.
                </p>
            </div>

            <ul class="space-y-3.5">
                {#each features as feature (feature.title)}
                    <li class="flex items-start gap-3">
                        <span
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"
                        >
                            <feature.icon class="size-4" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold">{feature.title}</p>
                            <p class="text-xs leading-relaxed text-white/65">
                                {feature.description}
                            </p>
                        </div>
                    </li>
                {/each}
            </ul>
        </div>

        <p class="relative text-xs text-white/50">
            &copy; {new Date().getFullYear()} SMK YPM-12 Tuban. Seluruh hak
            dilindungi.
        </p>
    </aside>

    <main class="flex flex-col justify-center px-5 py-10 sm:px-8">
        <div class="mx-auto w-full max-w-md">
            <Link
                href={home()}
                class="mb-8 flex items-center gap-3 lg:hidden"
                aria-label="Ke halaman utama"
            >
                <div
                    class="flex size-11 items-center justify-center rounded-2xl bg-white p-1 shadow-sm ring-1 ring-border"
                >
                    <AppLogoIcon class="size-full" />
                </div>
                <div>
                    <p class="text-sm font-semibold tracking-tight">
                        SMK YPM-12 Tuban
                    </p>
                    <p class="text-xs text-muted-foreground">
                        SIAKAD Absensi QR
                    </p>
                </div>
            </Link>

            <div class="mb-6 space-y-1.5">
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                    {title}
                </h1>
                <p class="text-sm leading-relaxed text-muted-foreground">
                    {description}
                </p>
            </div>

            <div
                class="rounded-2xl border border-border/80 bg-card p-5 shadow-card sm:p-6"
            >
                {@render children?.()}
            </div>

            <p class="mt-6 text-center text-xs text-muted-foreground">
                Butuh bantuan? Hubungi operator sekolah.
            </p>
        </div>
    </main>
</div>
