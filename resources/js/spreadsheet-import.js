// Reads a dropped .xlsx or .csv file into a grid of values (and the merged
// cells of an .xlsx), entirely in the browser: an .xlsx is a zip of XML files,
// unzipped with the built-in DecompressionStream, so no library is needed.

export class ImportError extends Error {}

/**
 * @returns {Promise<{cells: Array<Array<string|number|boolean|null>>, merges: Array<{row:number,col:number,rowspan:number,colspan:number}>}>}
 */
export async function readSpreadsheetFile(file) {
    const extension = file.name.split('.').pop().toLowerCase();

    if (extension === 'csv' || extension === 'txt') {
        return { cells: parseCsv(await file.text()), merges: [] };
    }
    if (extension === 'xlsx' || extension === 'xlsm') {
        return readXlsx(await file.arrayBuffer());
    }

    throw new ImportError('unsupported');
}

// ---------------------------------------------------------------- CSV

function parseCsv(text) {
    text = text.replace(/^﻿/, '');
    const firstLine = text.slice(0, text.indexOf('\n') >>> 0);
    const delimiter = [';', '\t', ','].reduce((best, candidate) =>
        count(firstLine, candidate) > count(firstLine, best) ? candidate : best, ',');

    const rows = [];
    let row = [];
    let field = '';
    let quoted = false;

    for (let i = 0; i < text.length; i++) {
        const char = text[i];
        if (quoted) {
            if (char === '"' && text[i + 1] === '"') {
                field += '"';
                i++;
            } else if (char === '"') {
                quoted = false;
            } else {
                field += char;
            }
        } else if (char === '"') {
            quoted = true;
        } else if (char === delimiter) {
            row.push(field);
            field = '';
        } else if (char === '\n' || char === '\r') {
            if (char === '\r' && text[i + 1] === '\n') i++;
            row.push(field);
            rows.push(row);
            row = [];
            field = '';
        } else {
            field += char;
        }
    }
    if (field !== '' || row.length) {
        row.push(field);
        rows.push(row);
    }

    return rows.map((cells) => cells.map(csvValue));
}

function csvValue(value) {
    const trimmed = value.trim();
    if (trimmed === '') return null;
    if (/^-?\d+([.,]\d+)?$/.test(trimmed)) return Number(trimmed.replace(',', '.'));

    return value;
}

function count(text, char) {
    return text.split(char).length - 1;
}

// ---------------------------------------------------------------- XLSX

const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

async function readXlsx(buffer) {
    const files = await unzip(buffer);
    const xml = async (path) => {
        const bytes = files.get(path);

        return bytes ? new DOMParser().parseFromString(new TextDecoder().decode(await bytes()), 'application/xml') : null;
    };

    const workbook = await xml('xl/workbook.xml');
    if (!workbook) throw new ImportError('invalid');

    // The first sheet of the workbook, through its relationship id.
    const firstSheet = workbook.getElementsByTagNameNS(MAIN_NS, 'sheet')[0];
    const relId = firstSheet?.getAttributeNS(REL_NS, 'id');
    const rels = await xml('xl/_rels/workbook.xml.rels');
    let target = 'worksheets/sheet1.xml';
    for (const rel of rels?.getElementsByTagName('Relationship') ?? []) {
        if (rel.getAttribute('Id') === relId) target = rel.getAttribute('Target');
    }
    const sheetPath = target.startsWith('/') ? target.slice(1) : `xl/${target.replace(/^\.\//, '')}`;

    const sheet = await xml(sheetPath);
    if (!sheet) throw new ImportError('invalid');

    const sharedStrings = [];
    const strings = await xml('xl/sharedStrings.xml');
    for (const item of strings?.getElementsByTagNameNS(MAIN_NS, 'si') ?? []) {
        sharedStrings.push(textOf(item));
    }

    const dateStyles = dateStyleIndexes(await xml('xl/styles.xml'));

    const cells = [];
    for (const cell of sheet.getElementsByTagNameNS(MAIN_NS, 'c')) {
        const { row, col } = parseRef(cell.getAttribute('r'));
        const value = cellValue(cell, sharedStrings, dateStyles);
        if (value === null) continue;
        (cells[row] ??= [])[col] = value;
    }

    const merges = [];
    for (const merge of sheet.getElementsByTagNameNS(MAIN_NS, 'mergeCell')) {
        const [from, to] = merge.getAttribute('ref').split(':').map(parseRef);
        if (from && to) {
            merges.push({ row: from.row, col: from.col, rowspan: to.row - from.row + 1, colspan: to.col - from.col + 1 });
        }
    }

    // Fill the holes left by empty cells, and make every row as wide as the widest.
    const height = Math.max(cells.length, ...merges.map((m) => m.row + m.rowspan));
    const width = Math.max(0, ...cells.map((r) => r?.length ?? 0), ...merges.map((m) => m.col + m.colspan));
    const grid = Array.from({ length: height }, (_, r) => Array.from({ length: width }, (_, c) => cells[r]?.[c] ?? null));

    return { cells: grid, merges };
}

function cellValue(cell, sharedStrings, dateStyles) {
    const type = cell.getAttribute('t');
    const raw = cell.getElementsByTagNameNS(MAIN_NS, 'v')[0]?.textContent;

    if (type === 'inlineStr') return textOf(cell.getElementsByTagNameNS(MAIN_NS, 'is')[0]) || null;
    if (raw === undefined || raw === '') return null;
    if (type === 's') return sharedStrings[Number(raw)] ?? null;
    if (type === 'b') return raw === '1';
    if (type === 'str' || type === 'e') return raw;

    const number = Number(raw);
    if (dateStyles.has(Number(cell.getAttribute('s') ?? -1))) return formatExcelDate(number);

    return Number.isFinite(number) ? number : raw;
}

// Rich text keeps its runs in several <t> elements.
function textOf(node) {
    if (!node) return '';

    return [...node.getElementsByTagNameNS(MAIN_NS, 't')].map((t) => t.textContent).join('');
}

function parseRef(ref) {
    const match = /^([A-Z]+)(\d+)$/.exec(ref ?? '');
    if (!match) return null;
    let col = 0;
    for (const letter of match[1]) col = col * 26 + (letter.charCodeAt(0) - 64);

    return { row: Number(match[2]) - 1, col: col - 1 };
}

// Styles whose number format is a date, so their serial numbers become dates.
function dateStyleIndexes(styles) {
    const indexes = new Set();
    if (!styles) return indexes;

    const builtInDates = new Set([14, 15, 16, 17, 18, 19, 20, 21, 22, 27, 30, 36, 45, 46, 47, 50, 57]);
    const customDates = new Set();
    for (const format of styles.getElementsByTagNameNS(MAIN_NS, 'numFmt')) {
        const code = format.getAttribute('formatCode').replace(/"[^"]*"|\[[^\]]*\]/g, '');
        if (/[dmy]/i.test(code)) customDates.add(Number(format.getAttribute('numFmtId')));
    }

    const cellXfs = styles.getElementsByTagNameNS(MAIN_NS, 'cellXfs')[0];
    [...(cellXfs?.getElementsByTagNameNS(MAIN_NS, 'xf') ?? [])].forEach((xf, index) => {
        const id = Number(xf.getAttribute('numFmtId'));
        if (builtInDates.has(id) || customDates.has(id)) indexes.add(index);
    });

    return indexes;
}

function formatExcelDate(serial) {
    // Excel counts days from 1899-12-30 (taking its 1900 leap-year bug into account).
    const date = new Date(Date.UTC(1899, 11, 30) + Math.round(serial * 86400000));
    const pad = (n) => String(n).padStart(2, '0');
    const day = `${pad(date.getUTCDate())}/${pad(date.getUTCMonth() + 1)}/${date.getUTCFullYear()}`;
    const hasTime = serial % 1 !== 0;

    return hasTime ? `${day} ${pad(date.getUTCHours())}:${pad(date.getUTCMinutes())}` : day;
}

/**
 * Lists the files of a zip archive, each with a function that returns its bytes.
 *
 * @returns {Promise<Map<string, () => Promise<Uint8Array>>>}
 */
async function unzip(buffer) {
    const view = new DataView(buffer);
    const bytes = new Uint8Array(buffer);

    // The end-of-central-directory record sits in the last 64 KiB.
    let end = -1;
    for (let i = buffer.byteLength - 22; i >= Math.max(0, buffer.byteLength - 65557); i--) {
        if (view.getUint32(i, true) === 0x06054b50) {
            end = i;
            break;
        }
    }
    if (end < 0) throw new ImportError('invalid');

    const entries = view.getUint16(end + 10, true);
    let offset = view.getUint32(end + 16, true);
    const files = new Map();

    for (let n = 0; n < entries; n++) {
        if (view.getUint32(offset, true) !== 0x02014b50) throw new ImportError('invalid');
        const method = view.getUint16(offset + 10, true);
        const compressedSize = view.getUint32(offset + 20, true);
        const nameLength = view.getUint16(offset + 28, true);
        const extraLength = view.getUint16(offset + 30, true);
        const commentLength = view.getUint16(offset + 32, true);
        const localOffset = view.getUint32(offset + 42, true);
        const name = new TextDecoder().decode(bytes.subarray(offset + 46, offset + 46 + nameLength));

        files.set(name, async () => {
            const dataStart = localOffset + 30 + view.getUint16(localOffset + 26, true) + view.getUint16(localOffset + 28, true);
            const data = bytes.subarray(dataStart, dataStart + compressedSize);
            if (method === 0) return data;
            if (method !== 8) throw new ImportError('invalid');

            const stream = new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'));

            return new Uint8Array(await new Response(stream).arrayBuffer());
        });

        offset += 46 + nameLength + extraLength + commentLength;
    }

    return files;
}
