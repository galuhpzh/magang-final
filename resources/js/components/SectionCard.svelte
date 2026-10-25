<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    let {
        title = '',
        description = '',
        actions,
        children,
        class: className = '',
        bodyClass = '',
    }: {
        title?: string;
        description?: string;
        actions?: Snippet;
        children?: Snippet;
        class?: string;
        bodyClass?: string;
    } = $props();
</script>

<section
    class={cn(
        'overflow-hidden rounded-2xl border border-border/80 bg-card shadow-card',
        className,
    )}
>
    {#if title || description || actions}
        <div
            class="flex flex-col gap-3 border-b border-border/70 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        >
            <div class="min-w-0">
                {#if title}
                    <h2 class="text-base font-semibold tracking-tight">{title}</h2>
                {/if}
                {#if description}
                    <p class="mt-0.5 text-sm text-muted-foreground">{description}</p>
                {/if}
            </div>
            {#if actions}
                <div class="flex shrink-0 flex-wrap gap-2">{@render actions()}</div>
            {/if}
        </div>
    {/if}
    <div class={cn('p-4 sm:p-6', bodyClass)}>
        {@render children?.()}
    </div>
</section>
