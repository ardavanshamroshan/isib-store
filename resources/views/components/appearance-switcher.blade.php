<div class="flex items-center justify-between gap-2 px-2 py-1" data-test="appearance-switcher" x-data>
    <flux:text size="sm" class="text-zinc-500 dark:text-zinc-400">{{ __('Appearance') }}</flux:text>

    <flux:radio.group variant="segmented" size="sm" x-model="$flux.appearance">
        <flux:radio value="light" icon="sun" :aria-label="__('Light')" />
        <flux:radio value="dark" icon="moon" :aria-label="__('Dark')" />
        <flux:radio value="system" icon="computer-desktop" :aria-label="__('System')" />
    </flux:radio.group>
</div>
