<?php

namespace App\Modules\Pages\Services;

use App\Modules\Pages\Models\PageVersion;
use Illuminate\Support\Facades\Cache;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\DiffOnlyOutputBuilder;

final class VersionDiff
{
    /**
     * Line diff of a version against the one before it (null for the first version).
     *
     * @return list<array{0: string, 1: string}>
     */
    public function between(?PageVersion $previous, PageVersion $version): array
    {
        return $this->lines($this->text($previous), $this->text($version));
    }

    /**
     * Number of added and removed lines, matching what between() shows. Cached, because the
     * version history needs it for every row and diffing long pages is expensive. The key
     * depends on the texts, so amended versions never get stale numbers.
     *
     * @return array{added: int, removed: int}
     */
    public function counts(?PageVersion $previous, PageVersion $version): array
    {
        $key = 'version-diff:'.hash('sha256', hash('sha256', $this->text($previous)).hash('sha256', $this->text($version)));

        return Cache::remember($key, now()->addDays(30), function () use ($previous, $version) {
            $types = array_count_values(array_column($this->between($previous, $version), 0));

            return ['added' => $types['add'] ?? 0, 'removed' => $types['remove'] ?? 0];
        });
    }

    private function text(?PageVersion $version): string
    {
        // The final newline keeps the last line unchanged when text is appended after it.
        return ($version->title ?? '')."\n\n".($version->content ?? '')."\n";
    }

    /**
     * Line diff as a list of [type, text]; type is 'add', 'remove' or 'same'.
     * Rendered in Blade with {{ }}, so the text is always escaped.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function lines(string $old, string $new): array
    {
        $differ = new Differ(new DiffOnlyOutputBuilder(''));
        $result = [];

        foreach ($differ->diffToArray($old, $new) as [$text, $type]) {
            if (! in_array($type, [Differ::OLD, Differ::ADDED, Differ::REMOVED], true)) {
                continue; // line-ending warnings
            }

            $result[] = [
                match ($type) {
                    Differ::ADDED => 'add',
                    Differ::REMOVED => 'remove',
                    default => 'same',
                },
                rtrim((string) $text, "\n"),
            ];
        }

        return $result;
    }
}
