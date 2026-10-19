import { router } from '@inertiajs/svelte';
import { toast } from 'svelte-sonner';
import type { FlashToast } from '@/types/ui';

/**
 * Durasi auto-dismiss toast — DESIGN.md §4:
 * sukses 3 detik, error 4 detik.
 */
const durations: Record<FlashToast['type'], number> = {
    success: 3000,
    info: 3000,
    warning: 4000,
    error: 4000,
};

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message, { duration: durations[data.type] });
    });
}
