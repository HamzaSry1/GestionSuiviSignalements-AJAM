<?php

namespace App\Services;

use App\Models\Spreadsheet;

/**
 * The formatting stored next to a grid: merged cells and the CSS classes
 * the grid puts on cells (alignment, tables, borders, bold).
 *
 * @phpstan-type Merge array{row: int, col: int, rowspan: int, colspan: int}
 * @phpstan-type CellClass array{row: int, col: int, className: string}
 * @phpstan-type Formatting array{merges: list<Merge>, classes: list<CellClass>}
 */
class SpreadsheetFormatting
{
    /** Class names the grid may store; anything else is rejected. */
    public const CLASS_NAMES = [
        'htLeft', 'htCenter', 'htRight', 'htJustify', 'htTop', 'htMiddle', 'htBottom',
        'ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-bold', 'ht-edge-top', 'ht-edge-start',
    ];

    /** Most merges or formatted cells one sheet may hold. */
    public const MAX_ENTRIES = 20000;

    /**
     * Returns the first problem found in the formatting, or null if it is valid.
     */
    public function firstError(mixed $formatting): ?string
    {
        if (! is_array($formatting)) {
            return __('The formatting is invalid.');
        }

        foreach (['merges', 'classes'] as $key) {
            $entries = $formatting[$key] ?? [];
            if (! is_array($entries) || count($entries) > self::MAX_ENTRIES) {
                return __('The formatting is invalid.');
            }
            foreach ($entries as $entry) {
                if (! $this->isValidEntry($key, $entry)) {
                    return __('The formatting is invalid.');
                }
            }
        }

        return null;
    }

    /**
     * Keeps only the known keys, re-indexes the lists and drops cells left
     * without a class, so equal formatting always compares equal.
     *
     * @param  array<string, mixed>|null  $formatting
     * @return Formatting|null
     */
    public function normalize(?array $formatting): ?array
    {
        if ($formatting === null) {
            return null;
        }

        $merges = array_values(array_map(fn (array $merge): array => [
            'row' => (int) $merge['row'],
            'col' => (int) $merge['col'],
            'rowspan' => (int) $merge['rowspan'],
            'colspan' => (int) $merge['colspan'],
        ], $formatting['merges'] ?? []));

        $classes = [];
        foreach ($formatting['classes'] ?? [] as $cell) {
            $names = array_values(array_unique(array_filter(explode(' ', (string) $cell['className']))));
            if ($names !== []) {
                $classes[] = ['row' => (int) $cell['row'], 'col' => (int) $cell['col'], 'className' => implode(' ', $names)];
            }
        }

        if ($merges === [] && $classes === []) {
            return null;
        }

        return ['merges' => $merges, 'classes' => $classes];
    }

    /**
     * How many rows and columns the formatting reaches.
     *
     * @param  array<string, mixed>|null  $formatting
     * @return array{rows: int, cols: int}
     */
    public function extent(?array $formatting): array
    {
        $rows = 0;
        $cols = 0;

        foreach ($formatting['merges'] ?? [] as $merge) {
            $rows = max($rows, $merge['row'] + $merge['rowspan']);
            $cols = max($cols, $merge['col'] + $merge['colspan']);
        }
        foreach ($formatting['classes'] ?? [] as $cell) {
            $rows = max($rows, $cell['row'] + 1);
            $cols = max($cols, $cell['col'] + 1);
        }

        return ['rows' => $rows, 'cols' => $cols];
    }

    private function isValidEntry(string $key, mixed $entry): bool
    {
        if (! is_array($entry) || ! $this->isIndex($entry['row'] ?? null, Spreadsheet::MAX_ROWS)
            || ! $this->isIndex($entry['col'] ?? null, Spreadsheet::MAX_COLS)) {
            return false;
        }

        if ($key === 'merges') {
            return $this->isIndex($entry['rowspan'] ?? null, Spreadsheet::MAX_ROWS + 1) && $entry['rowspan'] >= 1
                && $this->isIndex($entry['colspan'] ?? null, Spreadsheet::MAX_COLS + 1) && $entry['colspan'] >= 1;
        }

        $className = $entry['className'] ?? '';
        if (! is_string($className) || strlen($className) > 255) {
            return false;
        }

        return array_diff(array_filter(explode(' ', $className)), self::CLASS_NAMES) === [];
    }

    private function isIndex(mixed $value, int $limit): bool
    {
        return is_int($value) && $value >= 0 && $value < $limit;
    }
}
