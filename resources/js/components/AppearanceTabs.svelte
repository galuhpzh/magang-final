<script lang="ts">
    import Monitor from '@lucide/svelte/icons/monitor';
    import Moon from '@lucide/svelte/icons/moon';
    import Sun from '@lucide/svelte/icons/sun';
    import type { Component, SvelteComponent } from 'svelte';
    import { themeState } from '@/lib/theme.svelte';
    import { cn } from '@/lib/utils';
    import type { Appearance } from '@/types';

    const { appearance, updateAppearance } = themeState();

    type IconComponent =
        | Component<{ class?: string }>
        | (new (...args: any[]) => SvelteComponent<{ class?: string }>);

    const tabs: { value: Appearance; Icon: IconComponent; label: string }[] = [
        { value: 'light', Icon: Sun, label: 'Terang' },
        { value: 'dark', Icon: Moon, label: 'Gelap' },
        { value: 'system', Icon: Monitor, label: 'Sistem' },
    ];
</script>

<div class="grid gap-2 sm:grid-cols-3">
    {#each tabs as { value, Icon, label } (value)}
        {@const active = appearance.value === value}
        <button
            type="button"
            onclick={() => updateAppearance(value)}
            class={cn(
                'flex min-h-12 items-center gap-2.5 rounded-xl border px-4 text-sm font-semibold transition-colors',
                active
                    ? 'border-primary/25 bg-accent-soft text-primary'
                    : 'border-border/80 bg-card text-muted-foreground hover:bg-surface-2 hover:text-foreground',
            )}
            aria-pressed={active}
        >
            <Icon class="size-4" />
            {label}
        </button>
    {/each}
</div>
