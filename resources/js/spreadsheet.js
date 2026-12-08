import Handsontable from 'handsontable';
import { registerAllModules } from 'handsontable/registry';
import 'handsontable/styles/handsontable.min.css';
import 'handsontable/styles/ht-theme-main.min.css';

registerAllModules();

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
const saveButton = document.getElementById('save-button');

if (container) {
    init(container).catch((error) => {
        console.error(error);
        setStatus('Could not load the spreadsheet', true);
    });
}

async function init(el) {
    const url = el.dataset.url;
    const { data: sheet } = await request('GET', url);

    const hot = new Handsontable(el, {
        data: sheet.cells,
        themeName: 'ht-theme-main',
        licenseKey: LICENSE_KEY,
        rowHeaders: true,
        colHeaders: true,
        height: 'calc(100vh - 220px)',
        width: '100%',
        stretchH: 'none',
        contextMenu: true,
        dropdownMenu: true,
        filters: true,
        manualColumnResize: true,
        manualRowResize: true,
        copyPaste: true,
        undo: true,
        minSpareRows: 1,
        autoWrapRow: true,
        autoWrapCol: true,
    });

    let dirty = false;
    let saving = false;
    let timer = null;

    const save = async () => {
        clearTimeout(timer);
        if (!dirty || saving) return;
        saving = true;
        dirty = false;
        setStatus('Saving…');
        try {
            await request('PUT', url, { cells: hot.getSourceData() });
            setStatus(dirty ? 'Unsaved changes' : 'Saved');
        } catch (error) {
            dirty = true;
            setStatus(error.message || 'Save failed', true);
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
        setStatus('Unsaved changes');
        schedule();
    };

    hot.addHook('afterChange', (changes, source) => changes && markDirty(source));
    for (const hook of ['afterCreateRow', 'afterRemoveRow', 'afterCreateCol', 'afterRemoveCol']) {
        hot.addHook(hook, () => markDirty(hook));
    }

    saveButton?.addEventListener('click', () => { dirty = true; save(); });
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
        throw new Error('Network error, will retry');
    }

    if (res.ok) {
        return res.status === 204 ? null : res.json();
    }
    if (res.status === 422) {
        const payload = await res.json().catch(() => ({}));
        const first = Object.values(payload.errors ?? {})[0]?.[0];
        throw new Error(first ?? 'Invalid data');
    }
    if (res.status === 401 || res.status === 419) {
        throw new Error('Session expired, please reload the page');
    }
    throw new Error(`Request failed (${res.status})`);
}

function setStatus(text, isError = false) {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.classList.toggle('text-red-600', isError);
    statusEl.classList.toggle('text-gray-500', !isError);
}
