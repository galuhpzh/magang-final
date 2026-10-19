<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
    import { toUrl } from '@/lib/utils';
    import { edit } from '@/routes/security';
    import KeyRound from '@lucide/svelte/icons/key-round';

    const user = $derived(page.props.auth.user);
    const perluDiganti = $derived(!user?.password_changed_at);
</script>

{#if perluDiganti}
    <Alert class="border-warning bg-warning-soft">
        <KeyRound class="text-warning" />
        <AlertTitle>Pengingat kata sandi</AlertTitle>
        <AlertDescription>
            Anda belum pernah mengganti kata sandi sejak akun dibuat. Segera
            ganti kata sandi agar akun lebih aman.
            <TextLink href={toUrl(edit())} class="font-medium">
                Ganti kata sandi
            </TextLink>
        </AlertDescription>
    </Alert>
{/if}
