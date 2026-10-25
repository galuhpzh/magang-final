<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';
    import Sparkles from '@lucide/svelte/icons/sparkles';

    let {
        title,
        description = '',
        eyebrow = '',
        icon: Icon = Sparkles,
        actions,
        class: className = '',
    }: {
        title: string;
        description?: string;
        eyebrow?: string;
        icon?: typeof Sparkles;
        actions?: Snippet;
        class?: string;
    } = $props();
</script>

<header
    class={cn(
        'flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between',
        className,
    )}
>
    <div class="flex min-w-0 items-start gap-3.5">
        <span
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-accent-soft text-primary ring-1 ring-primary/10"
        >
            <Icon class="size-5" />
        </span>
        <div class="min-w-0 space-y-1">
            {#if eyebrow}
                <p
                    class="text-xs font-semibold tracking-[0.14em] text-muted-foreground uppercase"
                >
                    {eyebrow}
                </p>
            {/if}
            <h1
                class="text-2xl font-semibold tracking-tight text-foreground sm:text-3xl"
            >
                {title}
            </h1>
            {#if description}
                <p class="max-w-2xl text-sm leading-relaxed text-muted-foreground">
                    {description}
                </p>
            {/if}
        </div>
    </div>

    {#if actions}
        <div class="flex w-full shrink-0 flex-wrap gap-2 sm:w-auto sm:justify-end">
            {@render actions()}
        </div>
    {/if}
</header>
