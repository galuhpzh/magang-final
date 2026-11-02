<script lang="ts">
    let {
        class: className = '',
        ...rest
    }: {
        class?: string;
        [key: string]: unknown;
    } = $props();
</script>

<img
    src="/images/logo-sekolah.png"
    alt="Logo SMK YPM 12 Tuban"
    class={`object-contain ${className}`}
    {...rest}
/>
