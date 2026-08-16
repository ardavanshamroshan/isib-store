<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Colorize pretty-printed JSON for the business log viewer.
 *
 * Only `<`, `>` and `&` are escaped up front so the token pattern can still see
 * the string delimiters. The output is rendered inside a `<pre>` element, where
 * a bare quote carries no markup meaning.
 */
class JsonHighlighter
{
    private const TOKEN_PATTERN = '/(?<key>"(?:\\\\.|[^"\\\\])*")(?=\s*:)'
        .'|(?<string>"(?:\\\\.|[^"\\\\])*")'
        .'|(?<literal>\b(?:true|false|null)\b)'
        .'|(?<number>-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/';

    public function toHtml(string $json): HtmlString
    {
        $escaped = htmlspecialchars($json, ENT_NOQUOTES, 'UTF-8');

        $highlighted = preg_replace_callback(
            self::TOKEN_PATTERN,
            fn (array $match): string => sprintf(
                '<span class="%s">%s</span>',
                $this->tokenClass($match),
                $match[0],
            ),
            $escaped,
        );

        return new HtmlString($highlighted ?? $escaped);
    }

    /**
     * @param  array<array-key, string>  $match
     */
    private function tokenClass(array $match): string
    {
        return match (true) {
            ($match['key'] ?? '') !== '' => 'json-key',
            ($match['string'] ?? '') !== '' => 'json-string',
            ($match['literal'] ?? '') !== '' => 'json-literal',
            default => 'json-number',
        };
    }
}
