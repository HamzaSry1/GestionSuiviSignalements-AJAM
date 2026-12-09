/**
 * Graphiques de la page Statistiques et de son export PDF, dessinés en SVG/HTML sans bibliothèque.
 *
 * Chaque élément [data-chart] contient ses données en JSON et son type de graphique dans data-type ;
 * les couleurs viennent de data-chart-palette. Les deux sont réglés dans la page Paramétrage.
 * Types « part » (une valeur par élément) : secteurs, anneau, barres verticales ou horizontales.
 * Types « groupés » (unités × aboutissements) : totaux, barres groupées, empilées, horizontales, courbes.
 *
 * @author Hamza SRAIDI
 */

const decimal = document.documentElement.lang === 'fr' ? ',' : '.';
// Pourcentage entouré de marques « gauche à droite » pour que « 12,5 % » garde son ordre dans les pages en arabe.
const percent = (value, total) => `⁦${(total ? (value / total) * 100 : 0).toFixed(1).replace('.', decimal)} %⁩`;
const escape = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);


/** Un maximum d'axe et un pas « ronds » (1, 2, 5, 10...) pour des valeurs allant jusqu'à max. */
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

// ------------------------------------------------------------------ graphiques de part (une valeur par élément)

function pie(items, total, donut) {
    const size = 260, r = size / 2, inner = donut ? r * 0.58 : 0;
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

    return `<div class="flex flex-col items-center gap-4">
        <svg viewBox="0 0 ${size} ${size}" width="${size}" height="${size}" class="shrink-0">${slices}${labels}</svg>${legend(items)}</div>`;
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

    const chart = { pie: () => pie(items, total, false), donut: () => pie(items, total, true), bar: () => columns(items, total), hbar: () => rows(items, total) }[type]();
    const title = data.title ? `<h4 class="mb-4 text-center text-base font-bold text-gray-900" dir="auto">${escape(data.title)}</h4>` : '';

    return title + chart;
}

// ------------------------------------------------------------------ graphiques groupés (groupes × séries)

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

/**
 * Une colonne par aboutissement avec son total sur toutes les unités, la plus haute d'abord, d'une seule
 * couleur, avec sous les barres un tableau des catégories et des valeurs (comme le « histogramme avec
 * table de données » d'Excel).
 */
function totals(groups, series, color, data, t) {
    const items = series
        .map((s) => ({ label: s.label, value: groups.reduce((sum, g) => sum + (g.values[s.key] ?? 0), 0) }))
        .sort((a, b) => b.value - a.value);
    const { step, top } = axis(Math.max(...items.map((i) => i.value)));
    const left = 78, top0 = 48, plot = 280, labelH = 78, rowH = 30;
    const slot = Math.max(78, Math.min(130, Math.floor(1060 / items.length)));
    const width = left + items.length * slot + 8, height = top0 + plot + labelH + rowH + 8;
    const barW = Math.min(44, slot * 0.42), y = (v) => top0 + plot - (v / top) * plot, bottom = top0 + plot;
    const cell = (x, yy, w, h, html, style = '') => `<foreignObject x="${x}" y="${yy}" width="${w}" height="${h}"><div xmlns="http://www.w3.org/1999/xhtml" dir="auto" style="height:${h}px;display:flex;align-items:center;justify-content:center;text-align:center;font-size:11px;line-height:1.25;color:#374151;padding:2px 4px;box-sizing:border-box;${style}">${html}</div></foreignObject>`;

    let svg = data.title ? `<text x="${width / 2}" y="26" text-anchor="middle" font-size="17" font-weight="700" fill="#111827" direction="rtl" unicode-bidi="plaintext">${escape(data.title)}</text>` : '';
    for (let tick = 0; tick <= top; tick += step) {
        svg += `<line x1="${left}" x2="${width - 8}" y1="${y(tick)}" y2="${y(tick)}" stroke="${tick ? '#e5e7eb' : '#9ca3af'}"/><text x="${left - 10}" y="${y(tick)}" text-anchor="end" dominant-baseline="central" font-size="11" fill="#4b5563">${tick}</text>`;
    }
    // Table de données : un cadre, une colonne par aboutissement, et la ligne « Total ».
    svg += `<rect x="${left}" y="${bottom}" width="${width - 8 - left}" height="${labelH + rowH}" fill="none" stroke="#d1d5db"/>
        <line x1="8" x2="${width - 8}" y1="${bottom + labelH}" y2="${bottom + labelH}" stroke="#d1d5db"/>
        <rect x="8" y="${bottom + labelH}" width="${left - 8}" height="${rowH}" fill="none" stroke="#d1d5db"/>
        ${cell(8, bottom + labelH, left - 8, rowH, `<span style="display:inline-block;width:9px;height:9px;background:${color};margin-inline-end:5px"></span>${escape(t.total ?? 'Total')}`, 'font-size:12px;justify-content:flex-start')}`;
    items.forEach((item, n) => {
        const x = left + n * slot;
        if (n) svg += `<line x1="${x}" x2="${x}" y1="${bottom}" y2="${bottom + labelH + rowH}" stroke="#d1d5db"/>`;
        svg += `<rect x="${x + (slot - barW) / 2}" y="${y(item.value)}" width="${barW}" height="${(item.value / top) * plot}" fill="${color}"><title>${escape(item.label)} : ${item.value}</title></rect>`;
        svg += cell(x, bottom, slot, labelH, escape(item.label));
        svg += cell(x, bottom + labelH, slot, rowH, item.value, 'font-size:12px;font-weight:600;color:#111827');
    });

    return `<div class="overflow-x-auto" dir="ltr"><svg viewBox="0 0 ${width} ${height}" width="${width}" height="${height}" class="max-w-none mx-auto">${svg}</svg></div>`;
}

function renderGrouped(data, type, colors, t) {
    const series = data.series.map((s, n) => ({ ...s, color: colors[n % colors.length] }));
    const groups = data.groups.filter((g) => series.some((s) => g.values[s.key]));
    if (!groups.length || !series.length) return `<p class="py-8 text-center text-sm text-gray-500">${escape(t.empty)}</p>`;
    if (type === 'totals') return totals(groups, series, data.color ?? '#9b1c1c', data, t);

    const chart = { grouped: () => bars(groups, series, false), stacked: () => bars(groups, series, true), hstacked: () => horizontalStacked(groups, series), line: () => lines(groups, series) }[type]();

    return `<div class="space-y-4">${chart}${legend(series)}</div>`;
}

// ------------------------------------------------------------------ branchement sur la page

/**
 * Dessine tous les graphiques [data-chart] présents dans root (la page, ou une partie rechargée).
 */
export function initCharts(root = document) {
    const t = JSON.parse(root.querySelector('[data-chart-messages]')?.textContent ?? '{}');
    const colors = JSON.parse(root.querySelector('[data-chart-palette]')?.dataset.chartPalette ?? '["#1f5135"]');

    root.querySelectorAll('[data-swatch]').forEach((swatch) => {
        swatch.style.background = colors[Number(swatch.dataset.swatch) % colors.length];
    });

    for (const el of root.querySelectorAll('[data-chart]')) {
        const data = JSON.parse(el.querySelector('script[type="application/json"]').textContent);
        const render = el.dataset.chart === 'share' ? renderShare : renderGrouped;
        el.querySelector('[data-chart-canvas]').innerHTML = render(data, el.dataset.type, colors, t);
    }
}

initCharts();
