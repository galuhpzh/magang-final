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
    import ScanLine from '@lucide/svelte/icons/scan-line';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
</script>

<AppHead title="Scan QR" />

<h1 class="sr-only">Scan QR</h1>

<EmptyState
    icon={ScanLine}
    title="Pemindaian QR"
    description="Fitur scan QR absensi sedang dalam pengerjaan dan akan segera tersedia."
/>
