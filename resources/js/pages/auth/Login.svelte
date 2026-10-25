<script module lang="ts">
    export const layout = {
        title: 'Masuk',
        description: 'Masukkan NIS atau NIP beserta kata sandi akunmu.',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import CircleCheck from '@lucide/svelte/icons/circle-check';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { store } from '@/routes/login';

    let {
        status = '',
    }: {
        status?: string;
    } = $props();
</script>

<AppHead title="Masuk" />

{#if status}
    <div
        class="mb-5 flex items-start gap-2.5 rounded-xl bg-success-soft px-3.5 py-3 text-sm font-medium text-success"
        role="status"
    >
        <CircleCheck class="mt-0.5 size-4 shrink-0" />
        <span>{status}</span>
    </div>
{/if}

<Form
    {...store.form()}
    resetOnSuccess={['password']}
    class="flex flex-col gap-5"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-2">
            <Label for="login">NIS atau NIP</Label>
            <Input
                id="login"
                type="text"
                name="login"
                required
                autocomplete="username"
                inputmode="numeric"
                placeholder="Contoh: 12345"
                class="h-11"
            />
            <p class="text-xs text-muted-foreground">
                Siswa memakai NIS, guru dan admin memakai NIP.
            </p>
            <InputError message={errors.login} />
        </div>

        <div class="grid gap-2">
            <div class="flex items-center justify-between">
                <Label for="password">Kata sandi</Label>
            </div>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Kata sandi"
            />
            <InputError message={errors.password} />
        </div>

        <Label for="remember" class="flex w-fit items-center gap-2.5">
            <Checkbox id="remember" name="remember" />
            <span class="text-sm font-normal">Ingat saya di perangkat ini</span>
        </Label>

        <Button
            type="submit"
            size="lg"
            class="mt-1 w-full"
            disabled={processing}
            data-test="login-button"
        >
            {#if processing}<Spinner />{/if}
            Masuk
        </Button>
    {/snippet}
</Form>
