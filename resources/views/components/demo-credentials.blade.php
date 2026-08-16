@props([
    'email' => 'admin@example.com',
    'password' => 'password',
])

<div
    x-data="{
        copied: false,
        fill() {
            [['email', @js($email)], ['password', @js($password)]].forEach(([id, value]) => {
                const field = document.getElementById(id);

                if (! field) {
                    return;
                }

                field.value = value;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
        },
        async copy() {
            await navigator.clipboard.writeText(@js($email.' / '.$password));

            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },
    }"
    class="flex items-center justify-center gap-2 text-xs text-zinc-500 dark:text-zinc-400"
>
    <button
        type="button"
        x-on:click="fill()"
        class="cursor-pointer font-mono hover:text-zinc-800 dark:hover:text-white"
        data-test="fill-demo-credentials"
    >
        {{ $email }} · {{ $password }}
    </button>

    <button
        type="button"
        x-on:click="copy()"
        class="cursor-pointer hover:text-zinc-800 dark:hover:text-white"
        aria-label="{{ __('Copy demo credentials') }}"
        data-test="copy-demo-credentials"
    >
        <flux:icon.clipboard-document class="size-4" x-show="! copied" />
        <flux:icon.check class="size-4" x-show="copied" x-cloak />
    </button>
</div>
