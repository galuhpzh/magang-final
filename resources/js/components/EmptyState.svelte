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
        'flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed bg-surface px-6 py-12 text-center',
        className,
    )}
>
    <span
        class="flex size-10 items-center justify-center rounded-full bg-accent-soft text-primary"
    >
        <Icon class="size-5"></Icon>
    </span>
    <div class="flex flex-col gap-1">
        <p class="text-lg font-semibold text-foreground">{title}</p>
        {#if description}
            <p class="text-sm text-muted-foreground">{description}</p>
        {/if}
    </div>
    {@render action?.()}
</div>
