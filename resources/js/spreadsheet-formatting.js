import Handsontable from 'handsontable';

/**
 * Mise en forme des cellules du tableur, enregistrée avec le tableau : cellules fusionnées, volets figés
 * et classes CSS (police, couleurs, alignement, formats de nombre, tableaux, bordures).
 * Le serveur n'accepte que ces noms de classes (App\Services\SpreadsheetFormatting).
 *
 * Ce module fournit les options de restauration, la lecture de la mise en forme, le menu contextuel
 * et les commandes de la barre d'outils.
 *
 * @author Hamza SRAIDI
 */
const COLORS = ['red', 'orange', 'yellow', 'green', 'blue', 'purple', 'gray'];
const CLASS_NAMES = new Set([
    'htLeft', 'htCenter', 'htRight', 'htJustify', 'htTop', 'htMiddle', 'htBottom',
    'ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-edge-top', 'ht-edge-start',
    'ht-bold', 'ht-italic', 'ht-underline', 'ht-strike', 'ht-nowrap',
    'ht-fs-sm', 'ht-fs-lg', 'ht-fs-xl',
    'ht-num-number', 'ht-num-integer', 'ht-num-percent', 'ht-num-currency',
    ...COLORS.flatMap((color) => [`ht-color-${color}`, `ht-fill-${color}`]),
]);

const TABLE_CLASSES = ['ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-edge-top', 'ht-edge-start'];

/** Classes qui s'excluent : en poser une retire les autres du même groupe. */
const GROUPS = {
    align: (name) => ['htLeft', 'htCenter', 'htRight', 'htJustify'].includes(name),
    valign: (name) => ['htTop', 'htMiddle', 'htBottom'].includes(name),
    size: (name) => name.startsWith('ht-fs-'),
    number: (name) => name.startsWith('ht-num-'),
    color: (name) => name.startsWith('ht-color-'),
    fill: (name) => name.startsWith('ht-fill-'),
};

const MAX_FROZEN_ROWS = 100;
const MAX_FROZEN_COLS = 50;

/**
 * Options du tableur qui restaurent la mise en forme enregistrée, en ignorant ce qui sort de la grille.
 */
export function formattingOptions(formatting, rowCount, colCount) {
    const inside = ({ row, col }) => row < rowCount && col < colCount;

    return {
        cell: (formatting?.classes ?? []).filter(inside),
        mergeCells: (formatting?.merges ?? []).filter(
            (merge) => inside(merge) && merge.row + merge.rowspan <= rowCount && merge.col + merge.colspan <= colCount,
        ),
        fixedRowsTop: Math.min(formatting?.frozen?.rows ?? 0, rowCount),
        fixedColumnsStart: Math.min(formatting?.frozen?.cols ?? 0, colCount),
    };
}

/**
 * Relit la mise en forme depuis le tableur, sous la forme enregistrée par l'API.
 */
export function serializeFormatting(hot) {
    const classes = [];
    for (const meta of hot.getCellsMeta()) {
        const className = classNames(meta.className).filter((name) => CLASS_NAMES.has(name)).join(' ');
        if (className) {
            classes.push({ row: meta.row, col: meta.col, className });
        }
    }

    const merges = hot.getPlugin('mergeCells').mergedCellsCollection.mergedCells
        .map(({ row, col, rowspan, colspan }) => ({ row, col, rowspan, colspan }));

    const settings = hot.getSettings();
    const frozen = { rows: settings.fixedRowsTop || 0, cols: settings.fixedColumnsStart || 0 };

    return { merges, classes, frozen };
}

/**
 * Affichage du texte des cellules qui applique aussi les formats de nombre (nombre, entier,
 * pourcentage, monnaie) choisis dans la barre d'outils.
 */
export function createRenderer(locale) {
    const formats = {
        'ht-num-number': new Intl.NumberFormat(locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
        'ht-num-integer': new Intl.NumberFormat(locale, { maximumFractionDigits: 0 }),
        'ht-num-percent': new Intl.NumberFormat(locale, { style: 'percent', maximumFractionDigits: 2 }),
        'ht-num-currency': new Intl.NumberFormat(locale, { style: 'currency', currency: 'MAD' }),
    };

    return function formattedRenderer(hot, td, row, col, prop, value, cellProperties) {
        Handsontable.renderers.TextRenderer(hot, td, row, col, prop, value, cellProperties);

        const format = classNames(cellProperties.className).find((name) => formats[name]);
        const number = typeof value === 'string' ? Number(value.replace(',', '.').trim()) : Number(value);
        if (format && value !== null && value !== '' && Number.isFinite(number)) {
            td.textContent = formats[format].format(number);
        }
    };
}

/**
 * Menu contextuel (clic droit) : les entrées de Handsontable pour les lignes, colonnes, l'alignement et
 * la fusion, plus les entrées tableau, bordure, gras et effacement de la mise en forme.
 */
export function contextMenuItems(hot, t) {
    const run = (action) => (key, selection) => action(hot, rangesFromSelection(selection));

    return {
        row_above: {},
        row_below: {},
        col_left: {},
        col_right: {},
        sep1: { name: '---------' },
        remove_row: {},
        remove_col: {},
        sep2: { name: '---------' },
        format_table: { name: t.formatAsTable, callback: run(formatAsTable) },
        toggle_borders: { name: t.borders, callback: run((h, ranges) => toggleClass(h, ranges, 'ht-border', true)) },
        toggle_bold: { name: t.bold, callback: run((h, ranges) => toggleClass(h, ranges, 'ht-bold')) },
        alignment: {},
        mergeCells: {},
        clear_formatting: { name: t.clearFormatting, callback: run(clearFormatting) },
        sep3: { name: '---------' },
        undo: {},
        redo: {},
        sep4: { name: '---------' },
        copy: {},
        cut: {},
    };
}

/**
 * Commandes de la barre d'outils. Chacune reçoit le tableur, les plages sélectionnées et la valeur
 * du bouton ; celles qui ont besoin d'une sélection l'indiquent.
 */
export const commands = {
    undo: { run: (hot) => hot.undo() },
    redo: { run: (hot) => hot.redo() },
    toggle: { needsSelection: true, run: (hot, ranges, value) => toggleClass(hot, ranges, value) },
    borders: { needsSelection: true, run: (hot, ranges) => toggleClass(hot, ranges, 'ht-border', true) },
    align: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'align', value) },
    valign: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'valign', value) },
    size: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'size', value) },
    number: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'number', value) },
    color: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'color', value) },
    fill: { needsSelection: true, run: (hot, ranges, value) => setGroupClass(hot, ranges, 'fill', value) },
    table: { needsSelection: true, run: (hot, ranges) => formatAsTable(hot, ranges) },
    merge: { needsSelection: true, run: (hot, ranges) => toggleMerge(hot, ranges) },
    clear: { needsSelection: true, run: (hot, ranges) => clearFormatting(hot, ranges) },
    freeze: { run: (hot) => toggleFreeze(hot) },
    'row-above': { needsSelection: true, run: (hot, ranges) => hot.alter('insert_row_above', ranges[0].fromRow) },
    'row-below': { needsSelection: true, run: (hot, ranges) => hot.alter('insert_row_below', ranges[0].toRow) },
    'col-before': { needsSelection: true, run: (hot, ranges) => hot.alter('insert_col_start', ranges[0].fromCol) },
    'col-after': { needsSelection: true, run: (hot, ranges) => hot.alter('insert_col_end', ranges[0].toCol) },
    'remove-rows': { needsSelection: true, run: (hot, ranges) => removeLines(hot, ranges, 'row') },
    'remove-cols': { needsSelection: true, run: (hot, ranges) => removeLines(hot, ranges, 'col') },
};

/** La sélection actuelle du tableur sous forme de plages simples, ou une liste vide. */
export function selectedRanges(hot) {
    return (hot.getSelectedRange() ?? []).map((range) => normalize(range.from, range.to));
}

/** Classes de la cellule active, plus « frozen » quand des volets sont figés (pour allumer les boutons). */
export function activeClassNames(hot) {
    const cell = hot.getSelectedRangeLast()?.highlight;
    const names = cell && cell.row >= 0 && cell.col >= 0 ? classNames(hot.getCellMeta(cell.row, cell.col).className) : [];
    const settings = hot.getSettings();
    if (settings.fixedRowsTop || settings.fixedColumnsStart) {
        names.push('frozen');
    }

    return names;
}

/** La classe d'un groupe (taille, nombre…) portée par la cellule active, ou ''. */
export function activeGroupClass(names, group) {
    return names.find(GROUPS[group]) ?? '';
}

/**
 * Transforme chaque plage en tableau : cellules bordées, ligne d'en-tête colorée et lignes alternées,
 * comme « Mettre sous forme de tableau » d'Excel.
 */
export function formatAsTable(hot, ranges) {
    updateClasses(hot, ranges, (names, row, col, range) => {
        const kept = names.filter((name) => !TABLE_CLASSES.includes(name));
        kept.push('ht-table', ...edgeClasses(range, row, col));
        if (row === range.fromRow) {
            kept.push('ht-table-head');
        } else if ((row - range.fromRow) % 2 === 0) {
            kept.push('ht-table-band');
        }

        return kept;
    });
}

/** Ajoute une classe à toutes les cellules sélectionnées, ou la retire si elles l'ont toutes. */
export function toggleClass(hot, ranges, name, withEdges = false) {
    let allHaveIt = true;
    for (const range of ranges) {
        forEachCell(range, (row, col) => {
            allHaveIt &&= classNames(hot.getCellMeta(row, col).className).includes(name);
        });
    }

    updateClasses(hot, ranges, (names, row, col, range) => {
        const kept = names.filter((existing) => existing !== name && !(withEdges && existing.startsWith('ht-edge-')));

        return allHaveIt ? kept : [...kept, name, ...(withEdges ? edgeClasses(range, row, col) : [])];
    });
}

/** Remplace la classe d'un groupe (alignement, taille, couleur…) ; '' la retire. */
export function setGroupClass(hot, ranges, group, name) {
    updateClasses(hot, ranges, (names) => [...names.filter((existing) => !GROUPS[group](existing)), ...(name ? [name] : [])]);
}

/** Retire les classes et les fusions des cellules sélectionnées. */
export function clearFormatting(hot, ranges) {
    const mergeCells = hot.getPlugin('mergeCells');
    for (const range of ranges) {
        mergeCells.unmerge(range.fromRow, range.fromCol, range.toRow, range.toCol);
    }
    updateClasses(hot, ranges, () => []);
}

function toggleMerge(hot, ranges) {
    const mergeCells = hot.getPlugin('mergeCells');
    const { fromRow, fromCol, toRow, toCol } = ranges[0];
    const merged = mergeCells.mergedCellsCollection.get(fromRow, fromCol);

    if (merged && merged.row === fromRow && merged.col === fromCol
        && merged.row + merged.rowspan - 1 >= toRow && merged.col + merged.colspan - 1 >= toCol) {
        mergeCells.unmerge(fromRow, fromCol, toRow, toCol);
    } else if (fromRow !== toRow || fromCol !== toCol) {
        mergeCells.merge(fromRow, fromCol, toRow, toCol);
    }
    hot.render();
}

// Comme Excel : fige les lignes au-dessus et les colonnes avant la cellule active
// (la première ligne si A1 est active) ; un second clic libère les volets.
function toggleFreeze(hot) {
    const settings = hot.getSettings();
    if (settings.fixedRowsTop || settings.fixedColumnsStart) {
        hot.updateSettings({ fixedRowsTop: 0, fixedColumnsStart: 0 });
        return;
    }

    const cell = hot.getSelectedRangeLast()?.highlight;
    let rows = Math.max(0, cell?.row ?? 1);
    const cols = Math.max(0, cell?.col ?? 0);
    if (rows === 0 && cols === 0) rows = 1;

    hot.updateSettings({
        fixedRowsTop: Math.min(rows, MAX_FROZEN_ROWS),
        fixedColumnsStart: Math.min(cols, MAX_FROZEN_COLS),
    });
}

// Supprime en partant de la fin pour que les index précédents restent valables.
function removeLines(hot, ranges, axis) {
    const indexes = new Set();
    for (const range of ranges) {
        const [from, to] = axis === 'row' ? [range.fromRow, range.toRow] : [range.fromCol, range.toCol];
        for (let index = from; index <= to; index++) indexes.add(index);
    }
    const groups = [...indexes].sort((a, b) => b - a).map((index) => [index, 1]);
    hot.alter(axis === 'row' ? 'remove_row' : 'remove_col', groups);
}

function updateClasses(hot, ranges, change) {
    hot.batch(() => {
        for (const range of ranges) {
            forEachCell(range, (row, col) => {
                const names = change(classNames(hot.getCellMeta(row, col).className), row, col, range);
                hot.setCellMeta(row, col, 'className', [...new Set(names)].join(' '));
            });
        }
    });
    hot.render();
}

function edgeClasses(range, row, col) {
    const names = [];
    if (row === range.fromRow) names.push('ht-edge-top');
    if (col === range.fromCol) names.push('ht-edge-start');

    return names;
}

function rangesFromSelection(selection) {
    return (selection ?? []).map(({ start, end }) => normalize(start, end));
}

// Un clic sur un en-tête sélectionne à partir de l'index -1 : on ramène à la première vraie ligne/colonne.
function normalize(from, to) {
    return {
        fromRow: Math.max(0, Math.min(from.row, to.row)),
        toRow: Math.max(from.row, to.row),
        fromCol: Math.max(0, Math.min(from.col, to.col)),
        toCol: Math.max(from.col, to.col),
    };
}

function forEachCell(range, callback) {
    for (let row = range.fromRow; row <= range.toRow; row++) {
        for (let col = range.fromCol; col <= range.toCol; col++) {
            callback(row, col);
        }
    }
}

function classNames(className) {
    if (Array.isArray(className)) return [...className];

    return (className ?? '').split(' ').filter(Boolean);
}
