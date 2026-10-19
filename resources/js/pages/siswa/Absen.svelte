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
    import ClipboardCheck from '@lucide/svelte/icons/clipboard-check';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
</script>

<AppHead title="Absen" />

<h1 class="sr-only">Absen</h1>

<EmptyState
    icon={ClipboardCheck}
    title="Absensi QR"
    description="Fitur absensi sedang dalam pengerjaan dan akan segera tersedia."
/>
