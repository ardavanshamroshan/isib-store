@php
    $timezone = \App\Support\JalaliClock::timezone();
@endphp

<div
    x-data="{
        now: '',
        tick() {
            this.now = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                timeZone: @js($timezone),
            }).format(new Date())
        },
    }"
    x-init="tick(); setInterval(() => tick(), 1000)"
    x-text="now"
    data-test="jalali-clock"
    {{ $attributes->merge(['class' => 'text-sm tabular-nums text-zinc-500 dark:text-zinc-400']) }}
>{{ \App\Support\JalaliClock::format() }}</div>
