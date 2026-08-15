@php($showsDock = request()->routeIs('dashboard'))

<flux:footer
    class="relative overflow-hidden border-t border-zinc-200 !p-0 dark:border-zinc-700"
    data-test="admin-footer"
>
    @if ($showsDock)
        <div
            class="pointer-events-none absolute inset-0 z-0 flex items-center"
            aria-hidden="true"
            data-test="admin-footer-dock"
        >
            <x-macos-dock :frame="false" size="size-9" class="w-full opacity-25 dark:opacity-20" />
        </div>
    @endif

    <div class="relative z-10 flex justify-center py-2" data-test="admin-footer-message">
        <div class="flex max-w-full items-center gap-2 overflow-x-auto whitespace-nowrap bg-white/85 px-12 py-2 backdrop-blur-md [mask-image:linear-gradient(to_right,transparent,black_18%,black_82%,transparent)] dark:bg-zinc-950/85">
            <x-apple-mark class="h-4" :alt="__('Apple')" />

            <flux:text size="sm" class="font-medium whitespace-nowrap text-zinc-800 dark:text-zinc-100">
                {!! __('This project was built for the :company hiring task.', [
                    'company' => '<a href="'.e(config('isib.links.sib_irani')).'" target="_blank" rel="noopener noreferrer" class="text-brand-700 hover:underline dark:text-brand-300" data-test="sib-irani-link">'.e(__('Sib Irani')).'</a>',
                ]) !!}
            </flux:text>

            <flux:text size="sm" class="text-zinc-400 dark:text-zinc-500">·</flux:text>

            <flux:text size="sm" class="font-medium whitespace-nowrap text-zinc-800 dark:text-zinc-100">
                {{ config('isib.author.name') }}
            </flux:text>

            <a
                href="mailto:{{ config('isib.author.email') }}"
                class="font-mono text-sm font-medium whitespace-nowrap text-brand-700 hover:underline dark:text-brand-300"
                data-test="author-email"
            >
                {{ config('isib.author.email') }}
            </a>
        </div>
    </div>
</flux:footer>
