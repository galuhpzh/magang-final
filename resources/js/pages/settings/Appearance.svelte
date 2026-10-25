<script module lang="ts">
    import { edit as editAppearance } from '@/routes/appearance';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Pengaturan tampilan',
                href: editAppearance(),
            },
        ],
    };
</script>

<script lang="ts">
    import AppearanceTabs from '@/components/AppearanceTabs.svelte';
    import AppHead from '@/components/AppHead.svelte';
</script>

<AppHead title="Pengaturan tampilan" />

<div class="space-y-6">
    <div class="space-y-1">
        <h2 class="text-lg font-semibold tracking-tight">Tampilan</h2>
        <p class="text-sm text-muted-foreground">
            Pilih tema terang, gelap, atau ikuti pengaturan perangkat.
        </p>
    </div>
    <AppearanceTabs />
</div>
