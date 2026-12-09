// Charts of the report statistics page, drawn in SVG/HTML without a library.
// Each [data-chart] element holds its data as JSON; the user picks the chart
// type per chart and a colour palette for the whole page, both remembered in
// localStorage.

export const PALETTES = {
    institutional: ['#1f5135', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#a16207', '#64748b', '#be123c', '#15803d', '#9333ea'],
    vivid: ['#4e79a7', '#f28e2b', '#e15759', '#76b7b2', '#59a14f', '#edc948', '#b07aa1', '#ff9da7', '#9c755f', '#bab0ac', '#1f77b4', '#ff7f0e', '#2ca02c', '#d62728', '#9467bd', '#8c564b'],
    accessible: ['#0072b2', '#e69f00', '#009e73', '#d55e00', '#cc79a7', '#56b4e9', '#f0e442', '#000000', '#999999', '#882255', '#44aa99', '#117733', '#332288', '#aa4499', '#ddcc77', '#88ccee'],
    pastel: ['#8dd3c7', '#bebada', '#fb8072', '#80b1d3', '#fdb462', '#b3de69', '#fccde5', '#bc80bd', '#ccebc5', '#ffed6f', '#a6cee3', '#fdbf6f', '#cab2d6', '#b2df8a', '#fb9a99', '#d9d9d9'],
    earth: ['#7f2704', '#d94801', '#fd8d3c', '#8c510a', '#bf812d', '#dfc27d', '#543005', '#b35806', '#e08214', '#fdb863', '#c51b7d', '#de77ae', '#7b3294', '#a63603', '#f16913', '#fdae6b'],
    greens: ['#0b2e1c', '#1f5135', '#357f55', '#56a978', '#83c99e', '#b7e2c6', '#14402a', '#2a6a46', '#439566', '#6bbb8b', '#9dd6b2', '#cfeddb', '#0f3d26', '#4a8d62', '#a3cfb3', '#e1f4e8'],
};

export const CHART_TYPES = {
    share: ['pie', 'donut', 'bar', 'hbar'],
    grouped: ['grouped', 'stacked', 'hstacked', 'line'],
};

const STORAGE = 'reports.charts';
const decimal = document.documentElement.lang === 'fr' ? ',' : '.';
// Wrapped in left-to-right isolates so "12,5 %" keeps its order in Arabic pages.
const percent = (value, total) => `⁦${(total ? (value / total) * 100 : 0).toFixed(1).replace('.', decimal)} %⁩`;
const escape = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function loadSettings() {
    try {
        return JSON.parse(localStorage.getItem(STORAGE)) ?? {};
    } catch {
        return {};
    }
}

function saveSettings(settings) {
    try {
        localStorage.setItem(STORAGE, JSON.stringify(settings));
    } catch {
        // Private browsing: choices simply last for this page.
    }
}

/** A "nice" axis maximum and step for values up to max. */
function axis(max) {
    max = Math.max(1, max);
    const magnitude = 10 ** Math.floor(Math.log10(max));
    const step = Math.max(1, Math.ceil([0.2, 0.5, 1, 2, 5, 10].map((f) => f * magnitude).find((s) => max / s <= 6)));

    return { step, top: Math.ceil(max / step) * step };
}

function legend(entries) {
    return `<ul class="flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-gray-700">${entries
        .map((e) => `<li class="flex items-center gap-1.5"><span class="h-3 w-3 shrink-0 rounded-sm" style="background:${e.color}"></span><span dir="auto">${escape(e.label)}</span></li>`)
        .join('')}</ul>`;
}

// ------------------------------------------------------------------ share charts (one value per item)

function shareTable(items, total) {
    return `<ul class="w-full min-w-0 space-y-1.5 text-sm">${items
        .map((i) => `<li class="flex items-center gap-2"><span class="h-3 w-3 shrink-0 rounded-sm" style="background:${i.color}"></span>
            <span class="min-w-0 flex-1 truncate text-gray-700" title="${escape(i.label)}">${escape(i.label)}</span>
            <span class="tabular-nums text-gray-900">${i.value}</span><span class="w-16 text-end tabular-nums text-gray-500">${percent(i.value, total)}</span></li>`)
        .join('')}</ul>`;
}

function pie(items, total, donut) {
    const size = 220, r = size / 2, inner = donut ? r * 0.58 : 0;
    const at = (angle, dist) => [r + dist * Math.cos(angle), r + dist * Math.sin(angle)].map((n) => n.toFixed(2)).join(' ');
    let start = -Math.PI / 2, slices = '', labels = '';
    for (const item of items) {
        const sweep = (item.value / total) * 2 * Math.PI, end = start + sweep, large = sweep > Math.PI ? 1 : 0;
        const tip = `<title>${escape(item.label)} : ${item.value} (${percent(item.value, total)})</title>`;
        if (sweep >= 2 * Math.PI - 1e-4) {
            slices += `<circle cx="${r}" cy="${r}" r="${r}" fill="${item.color}">${tip}</circle>`;
        } else {
            const outer = `M ${at(start, r)} A ${r} ${r} 0 ${large} 1 ${at(end, r)}`;
            const path = donut ? `${outer} L ${at(end, inner)} A ${inner} ${inner} 0 ${large} 0 ${at(start, inner)} Z` : `M ${r} ${r} L ${at(start, r)} ${outer.slice(outer.indexOf('A'))} Z`;
            slices += `<path d="${path}" fill="${item.color}" stroke="#fff" stroke-width="1.5">${tip}</path>`;
        }
        if (item.value / total >= 0.05) {
            const [x, y] = at(start + sweep / 2, donut ? (r + inner) / 2 : r * 0.64).split(' ');
            labels += `<text x="${x}" y="${y}" text-anchor="middle" dominant-baseline="central" fill="#fff" font-size="12" font-weight="600" pointer-events="none" style="paint-order:stroke" stroke="rgba(0,0,0,.25)" stroke-width="2">${percent(item.value, total)}</text>`;
        }
        start = end;
    }
    if (donut) {
        slices += `<circle cx="${r}" cy="${r}" r="${inner}" fill="#fff"/><text x="${r}" y="${r - 6}" text-anchor="middle" font-size="22" font-weight="700" fill="#111827">${total}</text>`;
    }

    return `<div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start print:flex-col print:items-center">
        <svg viewBox="0 0 ${size} ${size}" width="${size}" height="${size}" class="shrink-0">${slices}${labels}</svg>${shareTable(items, total)}</div>`;
}

function columns(items, total) {
    const { step, top } = axis(Math.max(...items.map((i) => i.value)));
    const left = 40, plot = 220, labelH = 50, barW = Math.max(18, Math.min(56, Math.floor(620 / items.length) - 14));
    const slot = barW + 14, width = left + items.length * slot + 10, height = 14 + plot + labelH;
    const y = (v) => 14 + plot - (v / top) * plot;
    let svg = '';
    for (let t = 0; t <= top; t += step) {
        svg += `<line x1="${left}" x2="${width - 6}" y1="${y(t)}" y2="${y(t)}" stroke="${t ? '#e5e7eb' : '#9ca3af'}"/><text x="${left - 8}" y="${y(t)}" text-anchor="end" dominant-baseline="central" font-size="11" fill="#6b7280">${t}</text>`;
    }
    items.forEach((i, n) => {
        const x = left + n * slot + 7;
        svg += `<rect x="${x}" y="${y(i.value)}" width="${barW}" height="${(i.value / top) * plot}" rx="2" fill="${i.color}"><title>${escape(i.label)} : ${i.value} (${percent(i.value, total)})</title></rect>
            <text x="${x + barW / 2}" y="${y(i.value) - 5}" text-anchor="middle" font-size="11" fill="#374151">${i.value}</text>
            <foreignObject x="${x - 6}" y="${14 + plot + 6}" width="${barW + 12}" height="${labelH - 6}"><div xmlns="http://www.w3.org/1999/xhtml" style="font-size:10px;line-height:1.15;text-align:center;color:#374151;overflow:hidden">${escape(i.label)}</div></foreignObject>`;
    });

    return `<div class="overflow-x-auto" dir="ltr"><svg viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" class="max-w-none mx-auto">${svg}</svg></div>`;
}

function rows(items, total) {
    const max = Math.max(...items.map((i) => i.value));

    return `<div class="space-y-2 text-sm">${items
        .map((i) => `<div class="flex items-center gap-3" title="${escape(i.label)} : ${i.value} (${percent(i.value, total)})">
            <span class="w-40 shrink-0 truncate text-gray-700">${escape(i.label)}</span>
            <span class="h-4 flex-1 rounded bg-gray-100"><span class="block h-4 rounded" style="width:${(i.value / max) * 100}%;background:${i.color}"></span></span>
            <span class="w-24 shrink-0 text-end tabular-nums text-gray-700">${i.value} <span class="text-gray-400">· ${percent(i.value, total)}</span></span></div>`)
        .join('')}</div>`;
}

function renderShare(data, type, colors, t) {
    const items = data.items.map((item, n) => ({ ...item, color: colors[n % colors.length] })).filter((i) => i.value > 0);
    const total = items.reduce((sum, i) => sum + i.value, 0);
    if (!total) return `<p class="py-8 text-center text-sm text-gray-500">${escape(t.empty)}</p>`;

    return { pie: () => pie(items, total, false), donut: () => pie(items, total, true), bar: () => columns(items, total), hbar: () => rows(items, total) }[type]();
}

// ------------------------------------------------------------------ grouped charts (groups × series)

function bars(groups, series, stacked) {
    const totals = groups.map((g) => series.reduce((sum, s) => sum + (g.values[s.key] ?? 0), 0));
    const { step, top } = axis(stacked ? Math.max(...totals) : Math.max(...groups.flatMap((g) => series.map((s) => g.values[s.key] ?? 0))));
    const left = 44, plot = 260, labelH = 52, gap = 24;
    const barW = stacked ? Math.max(22, Math.min(64, Math.floor(1000 / groups.length) - gap)) : Math.max(6, Math.min(22, Math.floor((1060 / groups.length - gap) / series.length)));
    const groupW = (stacked ? barW : barW * series.length) + gap, width = left + groups.length * groupW + 8, height = 16 + plot + labelH;
    const y = (v) => 16 + plot - (v / top) * plot;
    let svg = '';
    for (let tick = 0; tick <= top; tick += step) {
        svg += `<line x1="${left}" x2="${width - 8}" y1="${y(tick)}" y2="${y(tick)}" stroke="${tick ? '#e5e7eb' : '#9ca3af'}"/><text x="${left - 8}" y="${y(tick)}" text-anchor="end" dominant-baseline="central" font-size="11" fill="#6b7280">${tick}</text>`;
    }
    groups.forEach((g, n) => {
        const x0 = left + n * groupW + gap / 2;
        let base = 0;
        series.forEach((s, k) => {
            const v = g.values[s.key] ?? 0;
            if (!v) return;
            const tip = `<title>${escape(g.label)} · ${escape(s.label)} : ${v}</title>`;
            if (stacked) {
                svg += `<rect x="${x0}" y="${y(base + v)}" width="${barW}" height="${(v / top) * plot}" fill="${s.color}" stroke="#fff" stroke-width="0.5">${tip}</rect>`;
                base += v;
            } else {
                svg += `<rect x="${x0 + k * barW}" y="${y(v)}" width="${barW - 1}" height="${(v / top) * plot}" rx="1.5" fill="${s.color}">${tip}</rect>`;
                if (barW >= 14) svg += `<text x="${x0 + k * barW + (barW - 1) / 2}" y="${y(v) - 4}" text-anchor="middle" font-size="10" fill="#374151">${v}</text>`;
            }
        });
        if (stacked) svg += `<text x="${x0 + barW / 2}" y="${y(base) - 5}" text-anchor="middle" font-size="11" font-weight="600" fill="#111827">${base}</text>`;
        svg += `<foreignObject x="${x0 - gap / 2 + 2}" y="${16 + plot + 6}" width="${groupW - 4}" height="${labelH - 6}"><div xmlns="http://www.w3.org/1999/xhtml" style="font-size:11px;line-height:1.15;text-align:center;color:#374151">${escape(g.label)}</div></foreignObject>`;
    });

    return `<div class="overflow-x-auto" dir="ltr"><svg viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" class="max-w-none">${svg}</svg></div>`;
}

function horizontalStacked(groups, series) {
    const totals = groups.map((g) => series.reduce((sum, s) => sum + (g.values[s.key] ?? 0), 0));
    const max = Math.max(...totals);

    return `<div class="space-y-2.5 text-sm">${groups
        .map((g, n) => `<div class="flex items-center gap-3">
            <span class="w-40 shrink-0 truncate text-gray-700" title="${escape(g.label)}">${escape(g.label)}</span>
            <span class="flex h-5 flex-1 overflow-hidden rounded bg-gray-100"><span class="flex h-5" style="width:${(totals[n] / max) * 100}%">${series
                .filter((s) => g.values[s.key])
                .map((s) => `<span class="block h-5" style="flex:${g.values[s.key]} 0 0;background:${s.color}" title="${escape(g.label)} · ${escape(s.label)} : ${g.values[s.key]}"></span>`)
                .join('')}</span></span>
            <span class="w-10 shrink-0 text-end tabular-nums font-semibold text-gray-900">${totals[n]}</span></div>`)
        .join('')}</div>`;
}

function lines(groups, series) {
    const { step, top } = axis(Math.max(...groups.flatMap((g) => series.map((s) => g.values[s.key] ?? 0))));
    const left = 44, plot = 260, labelH = 52, slot = Math.max(90, Math.floor(1000 / Math.max(1, groups.length)));
    const width = left + groups.length * slot + 8, height = 16 + plot + labelH;
    const y = (v) => 16 + plot - (v / top) * plot, x = (n) => left + n * slot + slot / 2;
    let svg = '';
    for (let tick = 0; tick <= top; tick += step) {
        svg += `<line x1="${left}" x2="${width - 8}" y1="${y(tick)}" y2="${y(tick)}" stroke="${tick ? '#e5e7eb' : '#9ca3af'}"/><text x="${left - 8}" y="${y(tick)}" text-anchor="end" dominant-baseline="central" font-size="11" fill="#6b7280">${tick}</text>`;
    }
    for (const s of series) {
        const points = groups.map((g, n) => [x(n), y(g.values[s.key] ?? 0)]);
        svg += `<polyline points="${points.map((p) => p.join(',')).join(' ')}" fill="none" stroke="${s.color}" stroke-width="2"/>`;
        groups.forEach((g, n) => {
            svg += `<circle cx="${points[n][0]}" cy="${points[n][1]}" r="3.5" fill="${s.color}"><title>${escape(g.label)} · ${escape(s.label)} : ${g.values[s.key] ?? 0}</title></circle>`;
        });
    }
    groups.forEach((g, n) => {
        svg += `<foreignObject x="${x(n) - slot / 2 + 2}" y="${16 + plot + 6}" width="${slot - 4}" height="${labelH - 6}"><div xmlns="http://www.w3.org/1999/xhtml" style="font-size:11px;line-height:1.15;text-align:center;color:#374151">${escape(g.label)}</div></foreignObject>`;
    });

    return `<div class="overflow-x-auto" dir="ltr"><svg viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" class="max-w-none">${svg}</svg></div>`;
}

function renderGrouped(data, type, colors, t) {
    const series = data.series.map((s, n) => ({ ...s, color: colors[n % colors.length] }));
    const groups = data.groups.filter((g) => series.some((s) => g.values[s.key]));
    if (!groups.length || !series.length) return `<p class="py-8 text-center text-sm text-gray-500">${escape(t.empty)}</p>`;

    const chart = { grouped: () => bars(groups, series, false), stacked: () => bars(groups, series, true), hstacked: () => horizontalStacked(groups, series), line: () => lines(groups, series) }[type]();

    return `<div class="space-y-4">${chart}${legend(series)}</div>`;
}

// ------------------------------------------------------------------ page wiring

export function initCharts(root = document) {
    const charts = [...root.querySelectorAll('[data-chart]')];
    if (!charts.length) return;

    const settings = loadSettings();
    const t = JSON.parse(root.querySelector('[data-chart-messages]')?.textContent ?? '{}');
    const paletteSelect = root.querySelector('[data-chart-palette]');
    const palette = () => PALETTES[settings.palette] ?? PALETTES.institutional;

    const draw = (el) => {
        const kind = el.dataset.chart;
        const select = el.querySelector('[data-chart-type]');
        const type = CHART_TYPES[kind].includes(select.value) ? select.value : CHART_TYPES[kind][0];
        const data = JSON.parse(el.querySelector('script[type="application/json"]').textContent);
        el.querySelector('[data-chart-canvas]').innerHTML = (kind === 'share' ? renderShare : renderGrouped)(data, type, palette(), t);
    };

    // Colour the swatches of the tables next to the charts.
    const paintSwatches = () => {
        root.querySelectorAll('[data-swatch]').forEach((swatch) => {
            swatch.style.background = palette()[Number(swatch.dataset.swatch) % palette().length];
        });
        root.querySelectorAll('[data-palette-preview]').forEach((preview) => {
            preview.innerHTML = palette().slice(0, 8).map((c) => `<span class="h-4 w-2.5 first:rounded-s last:rounded-e" style="background:${c}"></span>`).join('');
        });
    };

    for (const el of charts) {
        const select = el.querySelector('[data-chart-type]');
        const saved = settings.types?.[el.id];
        if (saved && CHART_TYPES[el.dataset.chart].includes(saved)) select.value = saved;
        select.addEventListener('change', () => {
            settings.types = { ...settings.types, [el.id]: select.value };
            saveSettings(settings);
            draw(el);
        });
        draw(el);
    }

    if (paletteSelect) {
        if (PALETTES[settings.palette]) paletteSelect.value = settings.palette;
        paletteSelect.addEventListener('change', () => {
            settings.palette = paletteSelect.value;
            saveSettings(settings);
            paintSwatches();
            charts.forEach(draw);
        });
    }
    paintSwatches();
}

initCharts();
