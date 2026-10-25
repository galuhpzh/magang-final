<script lang="ts">
    import type { Snippet } from 'svelte';
    import AppContent from '@/components/AppContent.svelte';
    import AppDock from '@/components/AppDock.svelte';
    import AppMobileHeader from '@/components/AppMobileHeader.svelte';
    import AppShell from '@/components/AppShell.svelte';
    import AppSidebar from '@/components/AppSidebar.svelte';
    import AppSidebarHeader from '@/components/AppSidebarHeader.svelte';
    import PasswordReminder from '@/components/PasswordReminder.svelte';
    import { Toaster } from '@/components/ui/sonner';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();
</script>

<AppShell variant="sidebar">
    <AppSidebar />
    <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
        <AppSidebarHeader {breadcrumbs} />
        <AppMobileHeader {breadcrumbs} />
        <div
            class="page-container flex flex-1 flex-col gap-5 pt-4 pb-safe-dock md:gap-6 md:pt-6 md:pb-10"
        >
            <PasswordReminder />
            {@render children?.()}
        </div>
    </AppContent>
    <Toaster />
    <AppDock />
</AppShell>
