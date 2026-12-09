import Handsontable from 'handsontable';
import { registerAllModules } from 'handsontable/registry';
import { registerLanguageDictionary, arAR, frFR } from 'handsontable/i18n';
import 'handsontable/styles/handsontable.min.css';
import 'handsontable/styles/ht-theme-main.min.css';
import '../css/spreadsheet.css';
import {
    contextMenuItems,
    formatAsTable,
    formattingOptions,
    selectedRanges,
    serializeFormatting,
} from './spreadsheet-formatting';

registerAllModules();
registerLanguageDictionary(arAR);
registerLanguageDictionary(frFR);

// 'non-commercial-and-evaluation' is only for non-commercial use and evaluation,
// and Handsontable 19+ no longer accepts it (the package is pinned to 18.1.x).
// For commercial use, buy a license and set VITE_HANDSONTABLE_LICENSE_KEY in .env.
const LICENSE_KEY = import.meta.env.VITE_HANDSONTABLE_LICENSE_KEY || 'non-commercial-and-evaluation';
const AUTOSAVE_DELAY_MS = 1500;

// Same-origin requests carry the session cookie; Sanctum treats them as
// stateful (first-party SPA) calls and checks the CSRF token from the page.
// Declared before init() runs: a const used earlier throws in dev mode.
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content;

const container = document.getElementById('spreadsheet');
const statusEl = document.getElementById('save-status');
const t = container ? JSON.parse(container.dataset.messages || '{}') : {};

if (container) {
    init(container).catch((error) => {
        console.error(error);
        setStatus(t.loadFailed, 'error');
    });
}

async function init(el) {
    const url = el.dataset.url;
    const readOnly = el.dataset.readonly === 'true';
    const { data: sheet } = await request('GET', url);
    const formatting = formattingOptions(sheet.formatting, sheet.cells.length, sheet.cells[0]?.length ?? 0);

    const hot = new Handsontable(el, {
        data: sheet.cells,
        readOnly,
        themeName: 'ht-theme-main',
        licenseKey: LICENSE_KEY,
        language: el.dataset.language,
        layoutDirection: el.dataset.direction,
        rowHeaders: true,
        colHeaders: true,
        height: 'calc(100vh - 220px)',
        width: '100%',
        stretchH: 'none',
        cell: formatting.cell,
        mergeCells: formatting.mergeCells,
        dropdownMenu: true,
        filters: true,
        manualColumnResize: true,
        manualRowResize: true,
        copyPaste: true,
        undo: true,
        minSpareRows: readOnly ? 0 : 1,
        autoWrapRow: true,
        autoWrapCol: true,
        outsideClickDeselects: false,
    });

    if (readOnly) {
        hot.updateSettings({ contextMenu: ['copy'] });
        return;
    }

    hot.updateSettings({ contextMenu: { items: contextMenuItems(hot, t) } });

    let dirty = false;
    let saving = false;
    let timer = null;

    const save = async () => {
        clearTimeout(timer);
        if (!dirty || saving) return;
        saving = true;
        dirty = false;
        setStatus(t.saving, 'busy');
        try {
            await request('PUT', url, { cells: hot.getSourceData(), formatting: serializeFormatting(hot) });
            setStatus(dirty ? t.unsaved : t.saved, dirty ? 'busy' : 'ok');
        } catch (error) {
            dirty = true;
            setStatus(error.message || t.failed, 'error');
        } finally {
            saving = false;
            if (dirty) schedule();
        }
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(save, AUTOSAVE_DELAY_MS);
    };

    const markDirty = (source) => {
        if (source === 'loadData') return;
        dirty = true;
        setStatus(t.unsaved, 'busy');
        schedule();
    };

    hot.addHook('afterChange', (changes, source) => changes && markDirty(source));
    for (const hook of ['afterCreateRow', 'afterRemoveRow', 'afterCreateCol', 'afterRemoveCol']) {
        hot.addHook(hook, () => markDirty(hook));
    }
    hot.addHook('afterSetCellMeta', (row, col, key) => key === 'className' && markDirty('format'));
    hot.addHook('afterMergeCells', (range, parent, auto) => !auto && markDirty('merge'));
    hot.addHook('afterUnmergeCells', (range, auto) => !auto && markDirty('unmerge'));

    const actions = {
        'add-row': () => hot.alter('insert_row_below'),
        'add-column': () => hot.alter('insert_col_end'),
        'format-table': () => {
            const ranges = selectedRanges(hot);
            if (!ranges.length) {
                setStatus(t.selectCells, 'error');
                return;
            }
            formatAsTable(hot, ranges);
        },
        'remove-rows': () => {
            const ranges = hot.getSelectedRange();
            if (!ranges?.length) {
                setStatus(t.selectRows, 'error');
                return;
            }
            // Delete bottom-up so earlier indexes stay valid.
            const rows = new Set();
            for (const range of ranges) {
                const from = Math.max(0, Math.min(range.from.row, range.to.row));
                const to = Math.max(range.from.row, range.to.row);
                for (let r = from; r <= to; r++) rows.add(r);
            }
            const groups = [...rows].sort((a, b) => b - a).map((row) => [row, 1]);
            hot.alter('remove_row', groups);
        },
    };
    document.querySelectorAll('[data-action]').forEach((button) => {
        button.addEventListener('click', () => actions[button.dataset.action]?.());
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            dirty = true;
            save();
        }
    });
    window.addEventListener('beforeunload', (event) => {
        if (dirty || saving) event.preventDefault();
    });

    // Submitting first saves pending edits, so the administration receives
    // exactly what the user sees.
    const submitButton = document.getElementById('submit-button');
    const submissionStatus = document.getElementById('submission-status');
    const submitUrl = el.dataset.submitUrl;

    submitButton?.addEventListener('click', async () => {
        if (!submitUrl || !window.confirm(t.confirmSubmit)) return;

        submitButton.disabled = true;
        try {
            while (saving) {
                await new Promise((resolve) => setTimeout(resolve, 100));
            }
            dirty = true;
            await save();
            if (dirty) return; // save() already showed the error

            setStatus(t.submitting, 'busy');
            await request('POST', submitUrl);
            setStatus(t.saved, 'ok');
            if (submissionStatus) {
                submissionStatus.textContent = `${t.submitted} (${t.justNow})`;
                submissionStatus.removeAttribute('title');
                submissionStatus.classList.remove('bg-amber-50', 'text-amber-700', 'ring-amber-600/20');
                submissionStatus.classList.add('bg-green-50', 'text-green-700', 'ring-green-600/20');
            }
        } catch (error) {
            setStatus(error.message || t.failed, 'error');
        } finally {
            submitButton.disabled = false;
        }
    });
}

async function request(method, url, body) {
    let res;
    try {
        res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF_TOKEN,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
    } catch (error) {
        console.error(error);
        throw new Error(t.network);
    }

    if (res.ok) {
        return res.status === 204 ? null : res.json();
    }
    if (res.status === 422) {
        const payload = await res.json().catch(() => ({}));
        const first = Object.values(payload.errors ?? {})[0]?.[0];
        throw new Error(first ?? t.invalid);
    }
    if (res.status === 401 || res.status === 419) {
        throw new Error(t.expired);
    }
    throw new Error(`${t.failed} (${res.status})`);
}

const STATUS_DOT = { ok: 'bg-green-500', busy: 'bg-amber-400', error: 'bg-red-500' };

/**
 * Shows the autosave state as a coloured dot and a short label.
 *
 * @param {string} text
 * @param {'ok'|'busy'|'error'} state
 */
function setStatus(text, state = 'ok') {
    if (!statusEl) return;
    const textEl = statusEl.querySelector('[data-text]') ?? statusEl;
    const dotEl = statusEl.querySelector('[data-dot]');
    textEl.textContent = text;
    statusEl.classList.toggle('text-red-600', state === 'error');
    statusEl.classList.toggle('text-gray-500', state !== 'error');
    if (dotEl) {
        dotEl.classList.remove(...Object.values(STATUS_DOT), 'animate-pulse');
        dotEl.classList.add(STATUS_DOT[state] ?? STATUS_DOT.ok);
        dotEl.classList.toggle('animate-pulse', state === 'busy');
    }
}
