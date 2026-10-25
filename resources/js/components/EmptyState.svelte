<script lang="ts">
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';
    import Inbox from '@lucide/svelte/icons/inbox';

    let {
        icon: Icon = Inbox,
        title,
        description = '',
        action,
        class: className = '',
    }: {
        icon?: typeof Inbox;
        title: string;
        description?: string;
        action?: Snippet;
        class?: string;
    } = $props();
</script>

<div
    class={cn(
        'flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-border bg-surface/70 px-6 py-12 text-center',
        className,
    )}
>
    <span
        class="flex size-14 items-center justify-center rounded-2xl bg-accent-soft text-primary shadow-sm"
    >
        <Icon class="size-6" />
    </span>
    <div class="flex max-w-sm flex-col gap-1.5">
        <p class="text-base font-semibold text-foreground">{title}</p>
        {#if description}
            <p class="text-sm leading-relaxed text-muted-foreground">
                {description}
            </p>
        {/if}
    </div>
    {@render action?.()}
</div>
