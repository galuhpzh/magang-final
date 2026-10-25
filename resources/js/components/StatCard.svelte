<script lang="ts">
    import { cn } from '@/lib/utils';
    import Activity from '@lucide/svelte/icons/activity';

    type Tone = 'primary' | 'success' | 'warning' | 'info' | 'sick' | 'error' | 'neutral';

    let {
        label,
        value,
        icon: Icon = Activity,
        tone = 'primary',
        hint = '',
        class: className = '',
    }: {
        label: string;
        value: string | number;
        icon?: typeof Activity;
        tone?: Tone;
        hint?: string;
        class?: string;
    } = $props();

    const tones: Record<Tone, string> = {
        primary: 'bg-accent-soft text-primary ring-primary/10',
        success: 'bg-success-soft text-success ring-success/10',
        warning: 'bg-warning-soft text-warning ring-warning/10',
        info: 'bg-info-soft text-info ring-info/10',
        sick: 'bg-sick-soft text-sick ring-sick/10',
        error: 'bg-error-soft text-error ring-error/10',
        neutral: 'bg-surface-2 text-muted-foreground ring-border',
    };
</script>

<div
    class={cn(
        'flex items-center gap-3 rounded-2xl border border-border/80 bg-card p-4 shadow-card',
        className,
    )}
>
    <span
        class={cn(
            'flex size-11 shrink-0 items-center justify-center rounded-xl ring-1',
            tones[tone],
        )}
    >
        <Icon class="size-5" />
    </span>
    <div class="min-w-0">
        <p class="truncate text-xs font-medium text-muted-foreground">{label}</p>
        <p class="text-xl font-semibold tracking-tight tabular-nums sm:text-2xl">
            {value}
        </p>
        {#if hint}
            <p class="mt-0.5 truncate text-xs text-subtle">{hint}</p>
        {/if}
    </div>
</div>
