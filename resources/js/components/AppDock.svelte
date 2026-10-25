<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import LogOut from '@lucide/svelte/icons/log-out';
    import Moon from '@lucide/svelte/icons/moon';
    import MoreHorizontal from '@lucide/svelte/icons/more-horizontal';
    import Settings from '@lucide/svelte/icons/settings';
    import Sun from '@lucide/svelte/icons/sun';
    import { Sheet, SheetContent } from '@/components/ui/sheet';
    import UserInfo from '@/components/UserInfo.svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import {
        mobileNavItemsForRole,
        overflowNavItemsForRole,
    } from '@/lib/navigation';
    import { themeState } from '@/lib/theme.svelte';
    import { cn } from '@/lib/utils';
    import { logout } from '@/routes';
    import { edit as editProfile } from '@/routes/profile';
    import type { Peran } from '@/types';
    import type { LinkComponentBaseProps } from '@inertiajs/core';

    const user = $derived(page.props.auth.user);
    const peran = $derived<Peran | null | undefined>(user?.role);
    const items = $derived(mobileNavItemsForRole(peran));
    const overflowItems = $derived(overflowNavItemsForRole(peran));
    const currentUrl = currentUrlState();
    const theme = themeState();
    const isDark = $derived(theme.resolvedAppearance() === 'dark');

    let sheetOpen = $state(false);

    const isActive = (
        href: NonNullable<LinkComponentBaseProps['href']>,
    ): boolean => currentUrl.isCurrentUrl(href, currentUrl.currentUrl);

    const overflowActive = $derived(
        overflowItems.some((item) => isActive(item.href)),
    );

    const roleLabel: Record<string, string> = {
        siswa: 'Siswa',
        guru: 'Guru',
        admin: 'Administrator',
        superadmin: 'Super Administrator',
    };

    function toggleTheme() {
        theme.updateAppearance(isDark ? 'light' : 'dark');
    }
</script>

<nav
    class="fixed inset-x-0 bottom-0 z-40 px-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:hidden"
    aria-label="Navigasi utama"
>
    <div
        class="mx-auto w-full max-w-lg rounded-3xl border border-border/70 bg-surface/90 shadow-dock backdrop-blur-xl"
    >
        <ul class="flex h-[4.25rem] items-stretch justify-around px-1.5">
            {#each items as item (item.title)}
                {@const active = isActive(item.href)}
                <li class="flex min-w-0 flex-1">
                    <Link
                        href={item.href}
                        class={cn(
                            'group flex min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-2xl px-1 text-[11px] font-semibold transition-colors duration-150',
                            active
                                ? 'text-primary'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                        aria-current={active ? 'page' : undefined}
                    >
                        <span
                            class={cn(
                                'flex h-8 w-12 items-center justify-center rounded-full transition-all duration-200',
                                active
                                    ? 'bg-accent-soft shadow-sm ring-1 ring-primary/10'
                                    : 'group-hover:bg-surface-2',
                            )}
                        >
                            <item.icon class="size-5" />
                        </span>
                        <span class="w-full truncate text-center">
                            {item.title}
                        </span>
                    </Link>
                </li>
            {/each}

            {#if overflowItems.length > 0}
                <li class="flex min-w-0 flex-1">
                    <button
                        type="button"
                        class={cn(
                            'group flex min-w-0 flex-1 flex-col items-center justify-center gap-1 rounded-2xl px-1 text-[11px] font-semibold transition-colors duration-150',
                            overflowActive
                                ? 'text-primary'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                        onclick={() => (sheetOpen = true)}
                        aria-label="Menu lainnya"
                        aria-haspopup="dialog"
                    >
                        <span
                            class={cn(
                                'flex h-8 w-12 items-center justify-center rounded-full transition-all duration-200',
                                overflowActive
                                    ? 'bg-accent-soft shadow-sm ring-1 ring-primary/10'
                                    : 'group-hover:bg-surface-2',
                            )}
                        >
                            <MoreHorizontal class="size-5" />
                        </span>
                        <span class="w-full truncate text-center">Lainnya</span>
                    </button>
                </li>
            {/if}
        </ul>
    </div>
</nav>

{#if overflowItems.length > 0}
    <Sheet bind:open={sheetOpen}>
        <SheetContent
            side="bottom"
            class="gap-0 rounded-t-3xl pb-[calc(1.25rem+env(safe-area-inset-bottom))]"
        >
            <div class="mx-auto mt-1 h-1.5 w-10 rounded-full bg-border"></div>

            <div
                class="mt-4 flex items-center gap-3 rounded-2xl border border-border/70 bg-surface-2/60 p-3"
            >
                {#if user}
                    <UserInfo {user} showEmail={false} />
                    <span
                        class="ml-auto shrink-0 rounded-full bg-accent-soft px-2.5 py-1 text-[11px] font-semibold text-primary"
                    >
                        {roleLabel[peran ?? ''] ?? 'Pengguna'}
                    </span>
                {/if}
            </div>

            <div class="mt-3 flex flex-col gap-1">
                {#each overflowItems as item (item.title)}
                    {@const active = isActive(item.href)}
                    <Link
                        href={item.href}
                        class={cn(
                            'flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium transition-colors',
                            active
                                ? 'bg-accent-soft text-primary'
                                : 'text-foreground hover:bg-surface-2',
                        )}
                        onclick={() => (sheetOpen = false)}
                    >
                        <item.icon class="size-5 text-muted-foreground" />
                        {item.title}
                    </Link>
                {/each}

                <Link
                    href={editProfile()}
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-medium text-foreground transition-colors hover:bg-surface-2"
                    onclick={() => (sheetOpen = false)}
                >
                    <Settings class="size-5 text-muted-foreground" />
                    Pengaturan Akun
                </Link>

                <button
                    type="button"
                    class="flex min-h-11 items-center gap-3 rounded-xl px-3 text-left text-sm font-medium text-foreground transition-colors hover:bg-surface-2"
                    onclick={toggleTheme}
                >
                    {#if isDark}
                        <Sun class="size-5 text-muted-foreground" />
                        Mode terang
                    {:else}
                        <Moon class="size-5 text-muted-foreground" />
                        Mode gelap
                    {/if}
                </button>
            </div>

            <div class="my-2 h-px bg-border"></div>

            <Link
                href={logout()}
                as="button"
                class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-medium text-error transition-colors hover:bg-error-soft"
            >
                <LogOut class="size-5" />
                Keluar
            </Link>
        </SheetContent>
    </Sheet>
{/if}
