<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use SplFileInfo;

class DockIcons
{
    /**
     * macOS application icons rendered in the dashboard dock ribbon.
     *
     * @return Collection<int, array{name: string, path: string}>
     */
    public static function all(): Collection
    {
        return once(fn (): Collection => collect(File::files(public_path('img/dock')))
            ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'png')
            ->map(fn (SplFileInfo $file): array => [
                'name' => Str::headline($file->getBasename('.png')),
                'path' => '/img/dock/'.$file->getFilename(),
            ])
            ->sortBy('name')
            ->values());
    }
}
