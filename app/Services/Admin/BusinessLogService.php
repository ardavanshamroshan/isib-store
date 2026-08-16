<?php

namespace App\Services\Admin;

use App\Support\BusinessEventLogger;
use Illuminate\Support\Str;

/**
 * Read side of the dedicated `business` log channel.
 *
 * The channel writes one JSON object per line, so each record is decoded
 * instead of regex-parsed, and the panel can render it as formatted JSON.
 */
class BusinessLogService
{
    /**
     * Bytes read from the end of the file so a large log cannot exhaust memory.
     */
    private const TAIL_BYTES = 512_000;

    public function path(): string
    {
        return (string) config('logging.channels.'.BusinessEventLogger::CHANNEL.'.path');
    }

    public function exists(): bool
    {
        return is_file($this->path());
    }

    public function size(): int
    {
        return $this->exists() ? (int) filesize($this->path()) : 0;
    }

    public function downloadName(): string
    {
        return 'business-'.now()->format('Y-m-d-His').'.log';
    }

    /**
     * Newest entries first.
     *
     * @return list<array{level: string, event: string, logged_at: ?string, context: array<string, mixed>, body: string}>
     */
    public function entries(int $limit = 200): array
    {
        if (! $this->exists()) {
            return [];
        }

        $lines = array_values(array_filter(
            explode("\n", $this->tail()),
            fn (string $line): bool => trim($line) !== '',
        ));

        return array_map(
            $this->parseLine(...),
            array_reverse(array_slice($lines, -$limit)),
        );
    }

    /**
     * Truncate rather than unlink so the open Monolog stream keeps working.
     */
    public function clear(): void
    {
        if ($this->exists()) {
            file_put_contents($this->path(), '');
        }
    }

    private function tail(): string
    {
        if ($this->size() <= self::TAIL_BYTES) {
            return (string) file_get_contents($this->path());
        }

        $handle = fopen($this->path(), 'rb');
        fseek($handle, -self::TAIL_BYTES, SEEK_END);
        $chunk = (string) fread($handle, self::TAIL_BYTES);
        fclose($handle);

        // The offset almost certainly lands mid-line, so drop that fragment.
        return Str::after($chunk, "\n");
    }

    /**
     * @return array{level: string, event: string, logged_at: ?string, context: array<string, mixed>, body: string}
     */
    private function parseLine(string $line): array
    {
        $record = json_decode($line, true);

        if (! is_array($record)) {
            return [
                'level' => 'unknown',
                'event' => 'unparsable',
                'logged_at' => null,
                'context' => [],
                'body' => $line,
            ];
        }

        $context = is_array($record['context'] ?? null) ? $record['context'] : [];

        return [
            'level' => Str::lower((string) ($record['level_name'] ?? 'info')),
            'event' => (string) ($context['event'] ?? $record['message'] ?? 'unknown'),
            'logged_at' => isset($record['datetime']) ? (string) $record['datetime'] : null,
            'context' => $context,
            'body' => json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: $line,
        ];
    }
}
