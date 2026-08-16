<?php

use App\Services\Admin\BusinessLogService;
use Flux\Flux;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

new #[Layout('layouts::admin')] #[Title('Business logs')] class extends Component
{
    public function mount(): void
    {
        $this->authorize('view-business-logs');
    }

    /**
     * @return list<array{level: string, event: string, logged_at: ?string, context: array<string, mixed>, body: string}>
     */
    #[Computed]
    public function entries(): array
    {
        return $this->logs()->entries();
    }

    #[Computed]
    public function fileName(): string
    {
        return basename($this->logs()->path());
    }

    #[Computed]
    public function fileSize(): string
    {
        return Number::fileSize($this->logs()->size(), precision: 1);
    }

    public function download(): ?BinaryFileResponse
    {
        $this->authorize('view-business-logs');

        if ($this->logs()->size() === 0) {
            Flux::toast(variant: 'warning', text: __('The business log is empty.'));

            return null;
        }

        return response()->download($this->logs()->path(), $this->logs()->downloadName());
    }

    public function clear(): void
    {
        $this->authorize('view-business-logs');

        $this->logs()->clear();

        unset($this->entries, $this->fileSize);

        Flux::toast(variant: 'success', text: __('Business log cleared.'));
    }

    public function eventColor(string $event): string
    {
        return match (true) {
            str_ends_with($event, '.failed') => 'red',
            str_ends_with($event, '.completed'), str_ends_with($event, '.received') => 'green',
            str_ends_with($event, '.started') => 'amber',
            str_ends_with($event, '.created') => 'blue',
            default => 'zinc',
        };
    }

    private function logs(): BusinessLogService
    {
        return app(BusinessLogService::class);
    }
}; ?>

<div class="space-y-6" data-test="business-logs-page">
    <div>
        <flux:heading size="xl">{{ __('Business logs') }}</flux:heading>
        <flux:text class="mt-1">{{ __('Structured order, payment, and delivery events from the :channel channel.', ['channel' => 'business']) }}</flux:text>
    </div>

    <div class="terminal" data-test="log-terminal">
        <div class="terminal-bar">
            <div class="flex items-center gap-1.5">
                <span class="terminal-dot bg-rose-500"></span>
                <span class="terminal-dot bg-amber-400"></span>
                <span class="terminal-dot bg-emerald-500"></span>
            </div>

            <div class="terminal-title">
                {{ $this->fileName }} — {{ count($this->entries) }} records — {{ $this->fileSize }}
            </div>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="terminal-action"
                    wire:click="$refresh"
                    title="{{ __('Refresh') }}"
                    aria-label="{{ __('Refresh') }}"
                    data-test="refresh-logs"
                >
                    <flux:icon.arrow-path variant="micro" class="size-4" />
                </button>

                <button
                    type="button"
                    class="terminal-action"
                    wire:click="download"
                    title="{{ __('Download') }}"
                    aria-label="{{ __('Download') }}"
                    data-test="download-logs"
                >
                    <flux:icon.arrow-down-tray variant="micro" class="size-4" />
                </button>

                <button
                    type="button"
                    class="terminal-action terminal-action-danger"
                    wire:click="clear"
                    wire:confirm="{{ __('Delete every business log entry? This cannot be undone.') }}"
                    title="{{ __('Clear log') }}"
                    aria-label="{{ __('Clear log') }}"
                    data-test="clear-logs"
                >
                    <flux:icon.trash variant="micro" class="size-4" />
                </button>
            </div>
        </div>

        <div class="terminal-body">
            <div class="terminal-prompt">
                <span><span class="terminal-user">isib@admin</span>:<span class="terminal-path">~/storage/logs</span>$</span>
                <span class="terminal-command">tail -n 200 {{ $this->fileName }}</span>
            </div>

            @forelse ($this->entries as $entry)
                <div class="terminal-entry" wire:key="log-{{ $loop->index }}">
                    <div class="terminal-meta">
                        <span class="terminal-time">[{{ $entry['logged_at'] ?? '—' }}]</span>
                        <span class="terminal-level">{{ $entry['level'] }}</span>
                        <span class="terminal-event terminal-event-{{ $this->eventColor($entry['event']) }}">{{ $entry['event'] }}</span>
                    </div>

                    <x-admin.json-block :json="$entry['body']" />
                </div>
            @empty
                <div class="terminal-empty">{{ __('No business events logged yet.') }}</div>
            @endforelse

            <div class="terminal-prompt">
                <span><span class="terminal-user">isib@admin</span>:<span class="terminal-path">~/storage/logs</span>$</span>
                <span class="terminal-cursor"></span>
            </div>
        </div>
    </div>
</div>
