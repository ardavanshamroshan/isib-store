@php($direction = \App\Support\Direction::current())

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ $direction }}"
>
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-900">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950">
            <flux:sidebar.header>
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    class="flex min-w-0 flex-1 items-center gap-2 rounded-xl bg-brand-100/70 px-2 py-1.5 dark:bg-brand-500/15"
                    data-test="sidebar-brand"
                >
                    <x-app-logo-icon class="size-6 shrink-0" alt="" />

                    <span class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">
                        {{ config('isib.name') }}
                    </span>

                    <span class="truncate font-mono text-[11px] text-brand-700 dark:text-brand-300">
                        {{ config('isib.code') }}
                    </span>
                </a>

                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <x-admin.sidebar-nav />

            <flux:spacer />

            <x-admin.developer-nav />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="border-b border-zinc-200 bg-white/80 backdrop-blur dark:border-zinc-700 dark:bg-zinc-950/80">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <div class="flex items-center gap-2">
                <x-apple-mark class="h-5" :alt="__('Apple')" />
                <flux:heading size="lg">{{ __('Admin panel') }}</flux:heading>
            </div>

            <flux:spacer />

            <div class="flex items-center gap-2 max-sm:hidden">
                <flux:icon.calendar variant="mini" class="text-zinc-400" />
                <x-jalali-clock />
            </div>


            <flux:dropdown position="top" align="end" class="lg:hidden">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Settings') }}
                    </flux:menu.item>

                    <flux:menu.separator />

                    <x-appearance-switcher />

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @include('partials.admin-footer')

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
