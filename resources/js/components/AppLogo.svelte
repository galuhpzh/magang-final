<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';

    const name = $derived(page.props.name ?? 'SIAKAD Absensi QR');
</script>

<div class="flex min-w-0 items-center gap-3">
    <div
        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-sm ring-1 ring-border"
    >
        <AppLogoIcon class="size-full" />
    </div>
    <div class="grid min-w-0 text-left">
        <span class="truncate text-sm leading-tight font-semibold">{name}</span>
        <span class="truncate text-xs text-muted-foreground"
            >SMK YPM-12 Tuban</span
        >
    </div>
</div>
