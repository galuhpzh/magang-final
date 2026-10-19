<script module lang="ts">
    import { pengguna } from '@/routes/admin';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Pengguna',
                href: pengguna(),
            },
        ],
    };
</script>

<script lang="ts">
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/EmptyState.svelte';
</script>

<AppHead title="Pengguna" />

<h1 class="sr-only">Pengguna</h1>

<EmptyState
    icon={Users}
    title="Data Pengguna"
    description="Manajemen siswa dan guru sedang dalam pengerjaan dan akan segera tersedia."
/>
