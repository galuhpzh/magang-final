<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Settings from '@lucide/svelte/icons/settings';
    import PageHeader from '@/components/PageHeader.svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { cn, toUrl } from '@/lib/utils';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const sidebarNavItems: NavItem[] = [
        { title: 'Profil', href: editProfile() },
        { title: 'Keamanan', href: editSecurity() },
        { title: 'Tampilan', href: editAppearance() },
    ];

    const url = currentUrlState();
</script>

<div class="space-y-5">
    <PageHeader
        eyebrow="Akun"
        title="Pengaturan"
        description="Kelola profil, keamanan, dan tampilan aplikasi Anda."
        icon={Settings}
    />

    <div class="flex flex-col gap-5 lg:flex-row lg:gap-8">
        <aside class="w-full lg:w-52">
            <nav
                class="flex gap-1.5 overflow-x-auto rounded-2xl border border-border/80 bg-card p-1.5 shadow-sm lg:flex-col"
                aria-label="Navigasi pengaturan"
            >
                {#each sidebarNavItems as item (toUrl(item.href))}
                    {@const active = url.isCurrentUrl(item.href, url.currentUrl)}
                    <Link
                        href={toUrl(item.href)}
                        class={cn(
                            'flex min-h-10 shrink-0 items-center justify-center rounded-xl px-4 text-sm font-semibold transition-colors lg:justify-start',
                            active
                                ? 'bg-accent-soft text-primary'
                                : 'text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                        )}
                        aria-current={active ? 'page' : undefined}
                    >
                        {item.title}
                    </Link>
                {/each}
            </nav>
        </aside>

        <div class="min-w-0 flex-1 md:max-w-2xl">
            <section class="space-y-8">
                {@render children?.()}
            </section>
        </div>
    </div>
</div>
