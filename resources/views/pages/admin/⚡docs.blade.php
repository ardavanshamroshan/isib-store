<?php

use App\Services\Admin\ProjectDocService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Guide')] class extends Component
{
    /** Shareable: the chosen language survives refresh and deep links. */
    #[Url(as: 'lang', keep: true)]
    public string $locale = ProjectDocService::DEFAULT_LOCALE;

    public function mount(): void
    {
        $this->authorize('view-business-logs');

        $this->locale = $this->docs()->normalizeLocale($this->locale);
    }

    public function switchLocale(string $locale): void
    {
        $this->locale = $this->docs()->normalizeLocale($locale);

        unset($this->doc, $this->updatedAt);
    }

    /**
     * @return array{locale: string, dir: string, intro: string, sections: list<array{anchor: string, title: string, html: string, children: list<array{anchor: string, title: string}>}>}
     */
    #[Computed]
    public function doc(): array
    {
        return $this->docs()->render($this->locale);
    }

    /**
     * @return list<array{locale: string, label: string, short: string, dir: string}>
     */
    #[Computed]
    public function languages(): array
    {
        return $this->docs()->languages();
    }

    #[Computed]
    public function updatedAt(): ?Carbon
    {
        return $this->docs()->updatedAt($this->locale);
    }

    private function docs(): ProjectDocService
    {
        return app(ProjectDocService::class);
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="flex size-10 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-500/15">
                <flux:icon.book-open class="size-6 text-brand-600 dark:text-brand-400" />
            </div>

            <div>
                <flux:heading size="xl">{{ __('Guide') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Project documentation rendered from the repository README.') }}</flux:text>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Segmented language switch. Always LTR so EN sits before FA. --}}
            <div class="doc-lang" dir="ltr" role="group" data-test="doc-lang-switch">
                @foreach ($this->languages as $language)
                    <button
                        type="button"
                        wire:click="switchLocale('{{ $language['locale'] }}')"
                        wire:loading.attr="disabled"
                        @class(['doc-lang-option', 'doc-lang-option-active' => $language['locale'] === $this->locale])
                        aria-pressed="{{ $language['locale'] === $this->locale ? 'true' : 'false' }}"
                    >
                        <span class="doc-lang-code">{{ $language['short'] }}</span>
                        <span dir="{{ $language['dir'] }}">{{ $language['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <flux:badge size="sm" color="zinc" class="font-mono">v{{ config('isib.version') }}</flux:badge>

            @if ($this->updatedAt)
                <flux:badge size="sm" color="lime">
                    {{ __('Updated') }} {{ $this->updatedAt->diffForHumans() }}
                </flux:badge>
            @endif
        </div>
    </div>

    @if ($this->doc['sections'] === [] && $this->doc['intro'] === '')
        <flux:callout variant="warning" icon="exclamation-triangle">
            <flux:callout.heading>{{ __('This documentation file is missing.') }}</flux:callout.heading>
            <flux:callout.text class="font-mono text-xs">
                {{ basename(app(ProjectDocService::class)->path($this->locale)) }}
            </flux:callout.text>
        </flux:callout>
    @else
        {{-- Direction follows the document, not the panel: EN renders LTR inside the RTL shell. --}}
        <div
            class="grid gap-6 lg:grid-cols-[17rem_minmax(0,1fr)] lg:items-start"
            dir="{{ $this->doc['dir'] }}"
            wire:key="doc-{{ $this->doc['locale'] }}"
            x-data="{
                active: @js($this->doc['sections'][0]['anchor'] ?? ''),
                activeChild: '',
                open(anchor) {
                    this.active = anchor;
                    this.activeChild = '';
                },
                openChild(parent, child) {
                    this.active = parent;
                    this.activeChild = child;
                },
                init() {
                    // Track the section in view so its child links reveal themselves.
                    const sections = new IntersectionObserver((entries) => {
                        const visible = entries
                            .filter((entry) => entry.isIntersecting)
                            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                        if (visible.length) {
                            this.active = visible[0].target.id;
                        }
                    }, { rootMargin: '-12% 0px -70% 0px' });

                    this.$el.querySelectorAll('[data-doc-section]').forEach((section) => sections.observe(section));

                    // Sub-headings share the observer so the open child highlights too.
                    const headings = new IntersectionObserver((entries) => {
                        const visible = entries
                            .filter((entry) => entry.isIntersecting)
                            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                        if (visible.length) {
                            this.activeChild = visible[0].target.id;
                        }
                    }, { rootMargin: '-15% 0px -70% 0px' });

                    this.$el.querySelectorAll('[data-doc-section] article h3[id]').forEach((h) => headings.observe(h));
                },
            }"
        >
            <flux:card @class(['hidden lg:sticky lg:top-4 lg:block', 'doc-toc-en' => $this->doc['locale'] === 'en'])>
                <flux:text size="sm" class="mb-3 font-medium">{{ __('On this page') }}</flux:text>

                <nav class="doc-toc" data-test="doc-toc">
                    @foreach ($this->doc['sections'] as $section)
                        @php($hasChildren = $section['children'] !== [])

                        <div class="doc-toc-group" @if ($hasChildren) data-has-children @endif>
                            <a
                                href="#{{ $section['anchor'] }}"
                                class="doc-toc-link"
                                @click="open('{{ $section['anchor'] }}')"
                                :class="active === '{{ $section['anchor'] }}' ? 'doc-toc-link-active' : ''"
                            >
                                <span class="doc-toc-bullet"></span>
                                <span class="truncate">{{ $section['title'] }}</span>

                                @if ($hasChildren)
                                    <flux:icon.chevron-down
                                        class="doc-toc-chevron"
                                        :class="active === '{{ $section['anchor'] }}' ? 'doc-toc-chevron-open' : ''"
                                    />
                                @endif
                            </a>

                            @if ($hasChildren)
                                {{-- Children collapse until their section is the one in view. --}}
                                <div
                                    class="doc-toc-children"
                                    :class="active === '{{ $section['anchor'] }}' ? 'doc-toc-children-open' : ''"
                                >
                                    <div class="doc-toc-children-inner">
                                        @foreach ($section['children'] as $child)
                                            <a
                                                href="#{{ $child['anchor'] }}"
                                                class="doc-toc-link doc-toc-link-sub"
                                                @click="openChild('{{ $section['anchor'] }}', '{{ $child['anchor'] }}')"
                                                :class="activeChild === '{{ $child['anchor'] }}' ? 'doc-toc-link-sub-active' : ''"
                                            >
                                                <span class="doc-toc-sub-dot"></span>
                                                <span class="truncate">{{ $child['title'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </nav>
            </flux:card>

            <div class="grid gap-6" data-test="doc-body">
                @if ($this->doc['intro'] !== '')
                    <flux:card class="doc-section-intro">
                        <article @class(['markdown-doc', 'markdown-doc-'.$this->doc['locale']])>
                            {!! $this->doc['intro'] !!}
                        </article>
                    </flux:card>
                @endif

                @foreach ($this->doc['sections'] as $section)
                    <section
                        id="{{ $section['anchor'] }}"
                        @class(['doc-section', 'doc-section-en' => $this->doc['locale'] === 'en'])
                        data-doc-section
                    >
                        <flux:card class="doc-section-card">
                            <header class="doc-section-head">
                                <flux:heading size="lg">{{ $section['title'] }}</flux:heading>

                                <a href="#{{ $section['anchor'] }}" class="doc-section-anchor" aria-hidden="true">#</a>
                            </header>

                            <article @class(['markdown-doc', 'markdown-doc-'.$this->doc['locale']])>
                                {!! $section['html'] !!}
                            </article>
                        </flux:card>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</div>
