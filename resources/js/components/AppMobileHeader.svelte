<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { themeState } from '@/lib/theme.svelte';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');
    const title = $derived(
        breadcrumbs.length > 0
            ? breadcrumbs[breadcrumbs.length - 1].title
            : (page.props.name as string) || 'SIAKAD',
    );

    function toggleTheme() {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }
</script>

<header
    class="sticky top-0 z-30 border-b border-border/70 bg-background/85 backdrop-blur-xl md:hidden"
>
    <div class="flex h-14 items-center gap-3 px-4">
        <Link
            href={toUrl(dashboard())}
            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-sm ring-1 ring-border"
            aria-label="Ke halaman utama"
        >
            <AppLogoIcon class="size-full" />
        </Link>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold tracking-tight">
                {title}
            </p>
            <p class="truncate text-[11px] text-muted-foreground">
                SMK YPM 12 Tuban
            </p>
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
