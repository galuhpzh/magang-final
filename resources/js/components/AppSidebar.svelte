<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { navItemsForRole } from '@/lib/navigation';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import type { NavItem, Peran } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    /*
     * Menu mengikuti role (DESIGN.md §2.5). Kolom `role` belum ada
     * sebelum fase auth; sampai saat itu semua user memakai menu default.
     */
    const peran = $derived(page.props.auth?.user?.role as Peran | null);
    const mainNavItems = $derived<NavItem[]>(navItemsForRole(peran));
</script>

<Sidebar collapsible="icon" variant="inset" class="border-sidebar-border/60">
    <SidebarHeader class="border-b border-sidebar-border/60 pb-3">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        <NavMain items={mainNavItems} />
    </SidebarContent>

    <SidebarFooter class="border-t border-sidebar-border/60 pt-3">
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
