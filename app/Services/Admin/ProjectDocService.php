<?php

namespace App\Services\Admin;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Renders the repository README files for the admin panel.
 *
 * Both languages are plain markdown at the project root, so the docs shipped
 * with the repository stay the single source of truth and cannot drift from
 * what the panel shows.
 *
 * The document is split on `##` headings so the page can render one card per
 * section instead of a single long wall of prose. Anchors follow GitHub slug
 * rules, which keeps in-page navigation consistent with the markdown links.
 */
class ProjectDocService
{
    /**
     * Supported document languages and their reading direction.
     *
     * @var array<string, array{file: string, dir: string, label: string, short: string}>
     */
    private const DOCUMENTS = [
        'en' => ['file' => 'README.md', 'dir' => 'ltr', 'label' => 'English', 'short' => 'EN'],
        'fa' => ['file' => 'README.fa.md', 'dir' => 'rtl', 'label' => 'فارسی', 'short' => 'FA'],
    ];

    public const DEFAULT_LOCALE = 'en';

    /**
     * @return list<array{locale: string, label: string, short: string, dir: string}>
     */
    public function languages(): array
    {
        return array_values(array_map(
            fn (array $document, string $locale): array => [
                'locale' => $locale,
                'label' => $document['label'],
                'short' => $document['short'],
                'dir' => $document['dir'],
            ],
            self::DOCUMENTS,
            array_keys(self::DOCUMENTS),
        ));
    }

    public function normalizeLocale(?string $locale): string
    {
        return isset(self::DOCUMENTS[$locale]) ? $locale : self::DEFAULT_LOCALE;
    }

    public function direction(string $locale): string
    {
        return self::DOCUMENTS[$this->normalizeLocale($locale)]['dir'];
    }

    public function path(string $locale = self::DEFAULT_LOCALE): string
    {
        return base_path(self::DOCUMENTS[$this->normalizeLocale($locale)]['file']);
    }

    public function exists(string $locale = self::DEFAULT_LOCALE): bool
    {
        return is_file($this->path($locale));
    }

    public function updatedAt(string $locale = self::DEFAULT_LOCALE): ?Carbon
    {
        return $this->exists($locale)
            ? Carbon::createFromTimestamp((int) filemtime($this->path($locale)))
            : null;
    }

    /**
     * @return array{
     *     locale: string,
     *     dir: string,
     *     intro: string,
     *     sections: list<array{anchor: string, title: string, html: string, children: list<array{anchor: string, title: string}>}>
     * }
     */
    public function render(string $locale = self::DEFAULT_LOCALE): array
    {
        $locale = $this->normalizeLocale($locale);
        $empty = ['locale' => $locale, 'dir' => $this->direction($locale), 'intro' => '', 'sections' => []];

        if (! $this->exists($locale)) {
            return $empty;
        }

        $chunks = $this->split((string) file_get_contents($this->path($locale)));
        $used = [];
        $sections = [];
        $intro = '';

        foreach ($chunks as $chunk) {
            $body = trim(implode("\n", $chunk['lines']));

            if ($chunk['title'] === null) {
                $intro = $body === '' ? '' : $this->toHtml($body);

                continue;
            }

            // The sidebar replaces the inline contents list.
            if ($this->isContentsHeading($chunk['title'])) {
                continue;
            }

            $anchor = $this->uniqueAnchor($chunk['title'], $used);
            $children = array_map(
                fn (string $title): array => [
                    'title' => $title,
                    'anchor' => $this->uniqueAnchor($title, $used),
                ],
                $chunk['subheadings'],
            );

            $sections[] = [
                'anchor' => $anchor,
                'title' => $chunk['title'],
                'html' => $this->withSubAnchors($this->toHtml($body), $children),
                'children' => $children,
            ];
        }

        return [
            'locale' => $locale,
            'dir' => $this->direction($locale),
            'intro' => $intro,
            'sections' => $sections,
        ];
    }

    /**
     * Own content, but raw HTML is stripped anyway: the panel should never
     * render markup that a future README edit pastes in.
     */
    private function toHtml(string $markdown): string
    {
        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * Splits the document into an intro chunk plus one chunk per `##` heading.
     *
     * Fence state is tracked so `#` comments inside shell blocks are never
     * mistaken for headings.
     *
     * @return list<array{title: ?string, lines: list<string>, subheadings: list<string>}>
     */
    private function split(string $markdown): array
    {
        $chunks = [];
        $current = ['title' => null, 'lines' => [], 'subheadings' => []];
        $inFence = false;

        foreach (preg_split('/\R/u', $markdown) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $inFence = ! $inFence;
                $current['lines'][] = $line;

                continue;
            }

            if (! $inFence) {
                if (preg_match('/^##\s+(.+?)\s*$/u', $line, $matches) === 1) {
                    $chunks[] = $current;
                    $current = [
                        'title' => $this->plainTitle($matches[1]),
                        'lines' => [],
                        'subheadings' => [],
                    ];

                    continue;
                }

                if (preg_match('/^###\s+(.+?)\s*$/u', $line, $matches) === 1) {
                    $current['subheadings'][] = $this->plainTitle($matches[1]);
                }

                // Cards provide the visual separation, so drop markdown rules.
                if (preg_match('/^-{3,}\s*$/', $line) === 1) {
                    continue;
                }

                // The page has its own language switcher; the file-to-file
                // links would 404 when rendered inside the panel.
                if ($this->isLanguageSwitchLine($line)) {
                    continue;
                }
            }

            $current['lines'][] = $line;
        }

        $chunks[] = $current;

        return array_values(array_filter(
            $chunks,
            fn (array $chunk): bool => $chunk['title'] !== null || trim(implode('', $chunk['lines'])) !== '',
        ));
    }

    private function isContentsHeading(string $title): bool
    {
        return in_array(Str::lower($title), ['contents', 'فهرست'], true);
    }

    private function isLanguageSwitchLine(string $line): bool
    {
        return str_contains($line, '·') && preg_match('/README(\.fa)?\.md/', $line) === 1;
    }

    private function plainTitle(string $title): string
    {
        return trim(str_replace('`', '', $title));
    }

    /**
     * GitHub slug rules: lowercase, drop punctuation, spaces to hyphens,
     * duplicates suffixed with an incrementing counter. Unicode letters are
     * preserved so Persian headings keep readable anchors.
     *
     * @param  array<string, int>  $used
     */
    private function uniqueAnchor(string $title, array &$used): string
    {
        $slug = Str::lower($title);
        $slug = (string) preg_replace('/[^\p{L}\p{N} \-_]/u', '', $slug);
        $slug = (string) preg_replace('/\s+/u', '-', trim($slug));
        $slug = $slug !== '' ? $slug : 'section';

        if (! isset($used[$slug])) {
            $used[$slug] = 0;

            return $slug;
        }

        return $slug.'-'.++$used[$slug];
    }

    /**
     * `h3` elements render in document order, so the extracted list can be
     * consumed sequentially instead of re-slugging the rendered markup.
     *
     * @param  list<array{anchor: string, title: string}>  $children
     */
    private function withSubAnchors(string $html, array $children): string
    {
        $index = 0;

        return (string) preg_replace_callback(
            '/<h3>/',
            function (array $matches) use (&$index, $children): string {
                $child = $children[$index] ?? null;
                $index++;

                return $child === null
                    ? $matches[0]
                    : '<h3 id="'.e($child['anchor']).'">';
            },
            $html,
        );
    }
}
