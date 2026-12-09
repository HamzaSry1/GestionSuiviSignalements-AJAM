<?php

namespace App\Services;

use App\Models\Spreadsheet;

/**
 * The formatting stored next to a grid: merged cells and the CSS classes
 * the grid puts on cells (fonts, colours, alignment, number formats, tables,
 * borders), plus the frozen rows and columns.
 *
 * @phpstan-type Merge array{row: int, col: int, rowspan: int, colspan: int}
 * @phpstan-type CellClass array{row: int, col: int, className: string}
 * @phpstan-type Frozen array{rows: int, cols: int}
 * @phpstan-type Formatting array{merges: list<Merge>, classes: list<CellClass>, frozen?: Frozen}
 */
class SpreadsheetFormatting
{
    /** Class names the grid may store, besides the colour ones; anything else is rejected. */
    public const CLASS_NAMES = [
        'htLeft', 'htCenter', 'htRight', 'htJustify', 'htTop', 'htMiddle', 'htBottom',
        'ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-edge-top', 'ht-edge-start',
        'ht-bold', 'ht-italic', 'ht-underline', 'ht-strike', 'ht-nowrap',
        'ht-fs-sm', 'ht-fs-lg', 'ht-fs-xl',
        'ht-num-number', 'ht-num-integer', 'ht-num-percent', 'ht-num-currency',
    ];

    /** Palette for text (ht-color-*) and fill (ht-fill-*) colours. */
    public const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'gray'];

    /** Most rows and columns that can be frozen. */
    public const MAX_FROZEN_ROWS = 100;

    public const MAX_FROZEN_COLS = 50;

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

        $frozen = $formatting['frozen'] ?? ['rows' => 0, 'cols' => 0];
        if (! is_array($frozen) || ! $this->isIndex($frozen['rows'] ?? null, self::MAX_FROZEN_ROWS + 1)
            || ! $this->isIndex($frozen['cols'] ?? null, self::MAX_FROZEN_COLS + 1)) {
            return __('The formatting is invalid.');
        }

        return null;
    }

    /**
     * Every class name the grid may store.
     *
     * @return list<string>
     */
    public function allowedClassNames(): array
    {
        $colors = [];
        foreach (self::COLORS as $color) {
            $colors[] = 'ht-color-'.$color;
            $colors[] = 'ht-fill-'.$color;
        }

        return [...self::CLASS_NAMES, ...$colors];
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

        $frozen = [
            'rows' => (int) ($formatting['frozen']['rows'] ?? 0),
            'cols' => (int) ($formatting['frozen']['cols'] ?? 0),
        ];
        $isFrozen = $frozen['rows'] > 0 || $frozen['cols'] > 0;

        if ($merges === [] && $classes === [] && ! $isFrozen) {
            return null;
        }

        return $isFrozen
            ? ['merges' => $merges, 'classes' => $classes, 'frozen' => $frozen]
            : ['merges' => $merges, 'classes' => $classes];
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

        return array_diff(array_filter(explode(' ', $className)), $this->allowedClassNames()) === [];
    }

    private function isIndex(mixed $value, int $limit): bool
    {
        return is_int($value) && $value >= 0 && $value < $limit;
    }
}
