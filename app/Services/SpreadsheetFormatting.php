<?php

namespace App\Services;

use App\Models\Spreadsheet;

/**
 * La mise en forme enregistrée à côté d'une grille : les cellules fusionnées, les classes CSS que le
 * tableur pose sur les cellules (police, couleurs, alignement, formats de nombre, tableaux, bordures),
 * et les lignes et colonnes figées.
 *
 * Cette classe la valide (seules les classes connues sont acceptées, contre l'injection de CSS ou de HTML),
 * la normalise avant enregistrement et calcule la zone qu'elle couvre.
 *
 * @author Hamza SRAIDI
 *
 * @phpstan-type Merge array{row: int, col: int, rowspan: int, colspan: int}
 * @phpstan-type CellClass array{row: int, col: int, className: string}
 * @phpstan-type Frozen array{rows: int, cols: int}
 * @phpstan-type Formatting array{merges: list<Merge>, classes: list<CellClass>, frozen?: Frozen}
 */
class SpreadsheetFormatting
{
    /** Classes que le tableur peut enregistrer, en plus des couleurs ; toute autre classe est refusée. */
    public const CLASS_NAMES = [
        'htLeft', 'htCenter', 'htRight', 'htJustify', 'htTop', 'htMiddle', 'htBottom',
        'ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-edge-top', 'ht-edge-start',
        'ht-bold', 'ht-italic', 'ht-underline', 'ht-strike', 'ht-nowrap',
        'ht-fs-sm', 'ht-fs-lg', 'ht-fs-xl',
        'ht-num-number', 'ht-num-integer', 'ht-num-percent', 'ht-num-currency',
    ];

    /** Couleurs proposées pour le texte (ht-color-*) et le fond (ht-fill-*). */
    public const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'gray'];

    /** Nombre maximal de lignes figées. */
    public const MAX_FROZEN_ROWS = 100;

    /** Nombre maximal de colonnes figées. */
    public const MAX_FROZEN_COLS = 50;

    /** Nombre maximal de fusions ou de cellules mises en forme dans un tableau. */
    public const MAX_ENTRIES = 20000;

    /**
     * Renvoie le premier problème trouvé dans la mise en forme, ou null si elle est valable.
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
     * Toutes les classes que le tableur a le droit d'enregistrer (classes fixes et classes de couleur).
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
     * Ne garde que les clés connues, renumérote les listes et retire les cellules restées sans classe,
     * pour que deux mises en forme identiques soient toujours égales (et qu'un enregistrement automatique
     * sans changement ne compte pas comme une modification). Renvoie null s'il n'y a aucune mise en forme.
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
     * Jusqu'à quelle ligne et quelle colonne va la mise en forme (cette zone est gardée lors de la
     * soumission, même si ses cellules sont vides).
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

    /**
     * Vérifie une fusion (position et taille dans les limites de la grille) ou une cellule mise en forme
     * (position valable, classes toutes autorisées, 255 caractères au plus).
     */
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

    /**
     * Vrai si la valeur est un entier entre 0 et la limite (exclue).
     */
    private function isIndex(mixed $value, int $limit): bool
    {
        return is_int($value) && $value >= 0 && $value < $limit;
    }
}
