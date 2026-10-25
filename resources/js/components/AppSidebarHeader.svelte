<script lang="ts">
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import { themeState } from '@/lib/theme.svelte';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');

    function toggleTheme() {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }
</script>

<header
    class="sticky top-0 z-30 hidden h-16 shrink-0 items-center border-b border-border/70 bg-background/80 backdrop-blur-xl transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 md:flex"
>
    <div class="page-container flex w-full items-center gap-3">
        <SidebarTrigger class="-ml-1" />

        <div class="min-w-0 flex-1">
            {#if breadcrumbs && breadcrumbs.length > 0}
                <Breadcrumbs {breadcrumbs} />
            {/if}
        </div>

        <button
            type="button"
            class="flex size-10 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-surface-2 hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            onclick={toggleTheme}
            aria-label={isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'}
        >
            {#if isDark}
                <Sun class="size-5" />
            {:else}
                <Moon class="size-5" />
            {/if}
        </button>
    </div>
</header>
