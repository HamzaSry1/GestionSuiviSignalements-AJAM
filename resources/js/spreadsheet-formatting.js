// Cell formatting kept with the sheet: merged cells and a few CSS classes.
// The server accepts only these class names (App\Services\SpreadsheetFormatting).
const CLASS_NAMES = new Set([
    'htLeft', 'htCenter', 'htRight', 'htJustify', 'htTop', 'htMiddle', 'htBottom',
    'ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-bold', 'ht-edge-top', 'ht-edge-start',
]);

const TABLE_CLASSES = ['ht-table', 'ht-table-head', 'ht-table-band', 'ht-border', 'ht-edge-top', 'ht-edge-start'];

/**
 * Grid options that restore saved formatting, skipping anything outside the grid.
 */
export function formattingOptions(formatting, rowCount, colCount) {
    const inside = ({ row, col }) => row < rowCount && col < colCount;

    return {
        cell: (formatting?.classes ?? []).filter(inside),
        mergeCells: (formatting?.merges ?? []).filter(
            (merge) => inside(merge) && merge.row + merge.rowspan <= rowCount && merge.col + merge.colspan <= colCount,
        ),
    };
}

/**
 * Reads the formatting back from the grid, in the shape the API stores.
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

    return { merges, classes };
}

/**
 * Context menu: Handsontable's row/column, alignment and merge entries,
 * plus table, border, bold and clear-formatting entries.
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

/** The grid's current selection as plain ranges, or an empty list. */
export function selectedRanges(hot) {
    return (hot.getSelectedRange() ?? []).map((range) => normalize(range.from, range.to));
}

/**
 * Turns each range into a table: bordered cells, a coloured header row and
 * banded rows, like Excel's "Format as Table".
 */
export function formatAsTable(hot, ranges) {
    hot.batch(() => {
        for (const range of ranges) {
            forEachCell(range, (row, col) => {
                const names = classNames(hot.getCellMeta(row, col).className).filter((name) => !TABLE_CLASSES.includes(name));
                names.push('ht-table', ...edgeClasses(range, row, col));
                if (row === range.fromRow) {
                    names.push('ht-table-head');
                } else if ((row - range.fromRow) % 2 === 0) {
                    names.push('ht-table-band');
                }
                hot.setCellMeta(row, col, 'className', names.join(' '));
            });
        }
    });
    hot.render();
}

/** Adds a class to every selected cell, or removes it if they all have it. */
export function toggleClass(hot, ranges, name, withEdges = false) {
    let allHaveIt = true;
    for (const range of ranges) {
        forEachCell(range, (row, col) => {
            allHaveIt &&= classNames(hot.getCellMeta(row, col).className).includes(name);
        });
    }

    hot.batch(() => {
        for (const range of ranges) {
            forEachCell(range, (row, col) => {
                const edges = withEdges ? edgeClasses(range, row, col) : [];
                let names = classNames(hot.getCellMeta(row, col).className)
                    .filter((existing) => existing !== name && !(withEdges && existing.startsWith('ht-edge-')));
                if (!allHaveIt) {
                    names = [...names, name, ...edges];
                }
                hot.setCellMeta(row, col, 'className', [...new Set(names)].join(' '));
            });
        }
    });
    hot.render();
}

/** Removes classes and merged cells from the selected cells. */
export function clearFormatting(hot, ranges) {
    const mergeCells = hot.getPlugin('mergeCells');
    hot.batch(() => {
        for (const range of ranges) {
            mergeCells.unmerge(range.fromRow, range.fromCol, range.toRow, range.toCol);
            forEachCell(range, (row, col) => hot.setCellMeta(row, col, 'className', ''));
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

// Header clicks select from index -1: clamp to the first real row/column.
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
    if (Array.isArray(className)) return className;

    return (className ?? '').split(' ').filter(Boolean);
}
