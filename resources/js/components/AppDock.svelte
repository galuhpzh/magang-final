<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { navItemsForRole } from '@/lib/navigation';
    import { cn, toUrl } from '@/lib/utils';
    import type { Peran } from '@/types';

    /*
     * Dock navigasi bawah — mobile/tablet (DESIGN.md §2.5).
     * Sidebar desktop digantikan dock ini di bawah breakpoint md;
     * item selalu memakai ikon + teks dan punya aria-label.
     */
    const peran = $derived(page.props.auth?.user?.role as Peran | null);
    const items = $derived(navItemsForRole(peran));
    const url = currentUrlState();
</script>

<nav
    aria-label="Navigasi utama"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden"
>
    <ul
        class="mx-auto flex h-16 w-full max-w-md items-stretch justify-around gap-1 px-2"
    >
        {#each items as item (toUrl(item.href))}
            <li class="flex-1">
                <Link
                    href={toUrl(item.href)}
                    aria-label={item.title}
                    aria-current={url.isCurrentUrl(item.href, url.currentUrl)
                        ? 'page'
                        : undefined}
                    class={cn(
                        'flex h-full flex-col items-center justify-center gap-0.5 rounded-full px-2 text-xs font-medium transition-colors',
                        url.isCurrentUrl(item.href, url.currentUrl)
                            ? 'bg-accent-soft text-primary'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {#if item.icon}
                        <item.icon class="size-5 shrink-0" />
                    {/if}
                    <span>{item.title}</span>
                </Link>
            </li>
        {/each}
    </ul>
</nav>
