@props(['json'])

<pre dir="ltr" {{ $attributes->class('json-view') }}>{!! app(App\Support\JsonHighlighter::class)->toHtml($json) !!}</pre>
