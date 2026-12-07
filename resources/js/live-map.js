/**
 * Live complaint map (Leaflet + OpenStreetMap).
 *
 * Markup contract, all inside one [data-live-map] root:
 *   data-feed-url       JSON snapshot endpoint (required)
 *   data-mode           "public" (popup per pin) or "admin" (detail panel)
 *   data-scroll-zoom    present = mouse wheel zooms the map
 *   data-fit-bounds     present = zoom to the pins on first load
 *   [data-live-map-canvas]    element Leaflet draws into
 *   [data-live-count="key"]   receives counts[key]
 *   [data-live-feed]          <ol> for recent status changes
 *   [data-live-status]        connection label
 *   [data-live-updated]       "diperbarui … lalu" label
 *   [data-status-toggle="pending"]  aria-pressed buttons (public and admin)
 *   [data-status-all]               button that presses every status toggle
 * Admin only:
 *   [data-range="7hari"]            aria-pressed buttons, refetch with ?rentang=
 *   [data-category-filter]          <select>
 *   [data-overdue-filter]           checkbox
 *   [data-live-detail]              panel for the selected pin
 */

const JEMBER_CENTER = [-8.1724, 113.7008];
const POLL_INTERVAL_MS = 20000;
const PULSE_DURATION_MS = 6000;
const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const STEPS = [
    ['pending', 'Masuk'],
    ['diproses', 'Diproses'],
    ['menunggu_verifikasi', 'Verifikasi'],
    ['selesai', 'Selesai'],
];
const STATUS_LABELS = {
    pending: 'Aduan baru',
    diproses: 'Ditangani',
    menunggu_verifikasi: 'Menunggu verifikasi',
    selesai: 'Selesai',
    ditolak: 'Ditolak',
    dibatalkan: 'Dibatalkan',
};
const ESCALATED_COLOR = '#6D28D9';
const OVERDUE_COLOR = '#B91C1C';

const numberFormat = new Intl.NumberFormat('id-ID');
const relativeFormat = new Intl.RelativeTimeFormat('id', { numeric: 'auto' });

function timeAgo(iso) {
    const seconds = Math.round((Date.parse(iso) - Date.now()) / 1000);
    const abs = Math.abs(seconds);

    if (abs < 60) return relativeFormat.format(Math.min(seconds, -1), 'second');
    if (abs < 3600) return relativeFormat.format(Math.round(seconds / 60), 'minute');
    if (abs < 86400) return relativeFormat.format(Math.round(seconds / 3600), 'hour');

    return relativeFormat.format(Math.round(seconds / 86400), 'day');
}

function element(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== null) node.textContent = text;

    return node;
}

function dot(color, size = 'h-2 w-2') {
    const node = element('span', `${size} shrink-0 rounded-full`);
    node.style.background = color;

    return node;
}

function progressBar(status) {
    const reached = STEPS.findIndex(([key]) => key === status);
    const wrapper = element('div', 'mt-3 grid grid-cols-3 gap-1.5');

    STEPS.forEach(([key, label], index) => {
        const step = element('div');
        const bar = element('div', 'h-1 rounded-full bg-line');
        if (index <= reached) bar.style.background = `var(--color-status-${key})`;
        step.append(bar, element('p', `mt-1 text-[11px] ${index <= reached ? 'font-semibold text-ink-900' : 'text-ink-700/70'}`, label));
        wrapper.append(step);
    });

    return wrapper;
}

function initLiveMap(root) {
    const L = window.L;
    const canvas = root.querySelector('[data-live-map-canvas]');
    if (!L || !canvas) return;

    const isAdmin = root.dataset.mode === 'admin';
    const hasStatusToggles = root.querySelector('[data-status-toggle]') !== null;
    const state = {
        markers: new Map(),
        firstLoad: true,
        generatedAt: null,
        selected: null,
        range: root.querySelector('[data-range][aria-pressed="true"]')?.dataset.range ?? null,
        statuses: new Set(),
        category: '',
        overdueOnly: false,
        timer: null,
    };

    root.querySelectorAll('[data-status-toggle][aria-pressed="true"]').forEach((button) => state.statuses.add(button.dataset.statusToggle));

    const map = L.map(canvas, {
        preferCanvas: true,
        zoomControl: false,
        scrollWheelZoom: 'scrollZoom' in root.dataset,
    }).setView(JEMBER_CENTER, 10);

    L.control.zoom({ position: 'bottomright', zoomInTitle: 'Perbesar', zoomOutTitle: 'Perkecil' }).addTo(map);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        className: 'live-map-tiles',
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const pinLayer = L.featureGroup().addTo(map);
    const effectLayer = L.layerGroup().addTo(map);
    let selectionRing = null;

    const statusLabel = root.querySelector('[data-live-status]');
    const updatedLabel = root.querySelector('[data-live-updated]');

    function pinStyle(data) {
        const isSelected = state.selected === data.ticket;
        let stroke = '#ffffff';
        if (isAdmin && data.is_escalated) stroke = ESCALATED_COLOR;
        else if (isAdmin && data.is_overdue) stroke = OVERDUE_COLOR;

        return {
            radius: isSelected ? 10 : 7,
            color: stroke,
            weight: stroke === '#ffffff' ? 2 : 3,
            fillColor: data.color,
            fillOpacity: 0.95,
        };
    }

    function pulse(data) {
        const icon = L.divIcon({
            className: 'live-map-pulse',
            iconSize: [40, 40],
            html: `<span style="--pulse-color:${data.color}"></span>`,
        });
        const ring = L.marker([data.lat, data.lng], { icon, interactive: false, keyboard: false }).addTo(effectLayer);
        setTimeout(() => effectLayer.removeLayer(ring), PULSE_DURATION_MS);
    }

    /** Titik tumbuh bersama saat peta pertama kali terisi. */
    function growIn(markers) {
        if (REDUCED_MOTION || !markers.length) return;
        const targets = markers.map((marker) => marker.getRadius());
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - start) / 700);
            const eased = 1 - (1 - progress) ** 3;
            markers.forEach((marker, index) => marker.setRadius(targets[index] * eased));
            if (progress < 1) requestAnimationFrame(step);
        };
        markers.forEach((marker) => marker.setRadius(0));
        requestAnimationFrame(step);
    }

    function popupContent(data) {
        const box = element('div', 'w-60 font-sans');
        box.append(
            element('p', 'font-mono text-[11px] text-ink-700', `${data.ticket} · ${timeAgo(data.created_at)}`),
            element('p', 'mt-1 text-sm font-semibold leading-snug text-ink-900', data.title),
            element('p', 'mt-0.5 text-xs text-ink-700', `${data.category} · Kec. ${data.district}`),
            progressBar(data.status),
        );
        const link = element('a', 'link mt-3 inline-block text-xs', 'Lacak tiket →');
        link.href = data.url;
        box.append(link);

        return box;
    }

    function passesFilters(data) {
        if (hasStatusToggles && !state.statuses.has(data.status)) return false;
        if (!isAdmin) return true;
        if (state.category && String(data.category.id) !== state.category) return false;
        if (state.overdueOnly && !data.is_overdue) return false;

        return true;
    }

    function applyFilters() {
        state.markers.forEach(({ marker, data }) => {
            if (passesFilters(data)) pinLayer.addLayer(marker);
            else pinLayer.removeLayer(marker);
        });
    }

    function select(ticket, { pan = false } = {}) {
        const entry = state.markers.get(ticket);
        if (!entry) return;

        if (!isAdmin) {
            if (pan) map.flyTo(entry.marker.getLatLng(), Math.max(map.getZoom(), 13), { duration: 0.6 });
            entry.marker.openPopup();
            return;
        }

        const previous = state.selected;
        state.selected = ticket;
        state.markers.get(previous)?.marker.setStyle(pinStyle(state.markers.get(previous).data));
        entry.marker.setStyle(pinStyle(entry.data)).bringToFront();

        if (selectionRing) effectLayer.removeLayer(selectionRing);
        selectionRing = L.circleMarker(entry.marker.getLatLng(), {
            radius: 18, color: entry.data.color, weight: 1.5, fill: false, dashArray: '3 5', interactive: false,
        }).addTo(effectLayer);

        if (pan) map.flyTo(entry.marker.getLatLng(), Math.max(map.getZoom(), 13), { duration: 0.6 });
        renderDetail(entry.data);
    }

    function clearSelection() {
        const previous = state.markers.get(state.selected);
        state.selected = null;
        if (previous) previous.marker.setStyle(pinStyle(previous.data));
        if (selectionRing) effectLayer.removeLayer(selectionRing);
        selectionRing = null;
        renderDetail(null);
    }

    function renderDetail(data) {
        const panel = root.querySelector('[data-live-detail]');
        if (!panel) return;

        const empty = panel.querySelector('[data-live-detail-empty]');
        const body = panel.querySelector('[data-live-detail-body]');
        empty.hidden = data !== null;
        body.hidden = data === null;
        body.replaceChildren();
        if (!data) return;

        if (data.photo) {
            const image = element('img', 'aspect-[16/9] w-full rounded-md object-cover');
            image.src = data.photo;
            image.alt = `Foto bukti ${data.ticket}`;
            body.append(image);
        }

        const head = element('div', 'flex items-start justify-between gap-3');
        const titleBox = element('div');
        titleBox.append(
            element('p', 'ticket text-xs', `${data.ticket} · ${timeAgo(data.created_at)}`),
            element('h2', 'mt-1 text-lg font-bold leading-snug', data.title),
        );
        const close = element('button', 'rounded-md p-1 text-ink-700 hover:bg-paper', '✕');
        close.type = 'button';
        close.setAttribute('aria-label', 'Tutup detail');
        close.addEventListener('click', clearSelection);
        head.append(titleBox, close);
        body.append(head);

        const badges = element('div', 'mt-3 flex flex-wrap gap-1.5');
        const badge = element('span', 'inline-flex items-center gap-1.5 rounded border border-line bg-white px-2 py-0.5 text-xs font-semibold');
        badge.append(dot(data.color), document.createTextNode(data.status_label));
        badges.append(badge);
        if (data.is_escalated) {
            badges.append(element('span', 'inline-flex items-center rounded border border-violet-300 bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-900', 'Tereskalasi'));
        }
        body.append(badges);

        if (data.is_open && data.due_at) {
            const days = Math.ceil((Date.parse(data.due_at) - Date.now()) / 86400000);
            const sla = element('p', `mt-4 rounded-md px-3 py-2 text-sm font-semibold ${data.is_overdue ? 'bg-red-50 text-red-800' : 'bg-primary-50 text-primary-800'}`);
            sla.textContent = data.is_overdue
                ? `Melewati SLA ${Math.max(1, Math.abs(days))} hari`
                : (days <= 1 ? 'Batas SLA hari ini' : `Sisa ${days} hari menuju batas SLA`);
            body.append(sla);
        }

        const facts = element('dl', 'mt-4 divide-y divide-line text-sm');
        [
            ['Lokasi', data.address || '—'],
            ['Kecamatan', data.district],
            ['Kategori', data.category.name],
            ['Dibuat', new Date(data.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })],
        ].forEach(([term, value]) => {
            const row = element('div', 'flex justify-between gap-4 py-2');
            row.append(element('dt', 'text-ink-700', term), element('dd', 'text-right font-medium', value));
            facts.append(row);
        });
        body.append(facts);

        const open = element('a', 'btn btn-primary mt-5 w-full', 'Buka detail & tindak lanjut →');
        open.href = data.url;
        body.append(open);
    }

    function renderMarkers(incoming) {
        const seen = new Set();

        incoming.forEach((data) => {
            seen.add(data.ticket);
            const existing = state.markers.get(data.ticket);

            if (existing) {
                const changed = existing.data.status !== data.status
                    || existing.data.is_escalated !== data.is_escalated
                    || existing.data.is_overdue !== data.is_overdue;
                existing.data = data;
                existing.marker.setStyle(pinStyle(data));
                if (changed) {
                    pulse(data);
                    if (state.selected === data.ticket) renderDetail(data);
                }
                return;
            }

            const marker = L.circleMarker([data.lat, data.lng], pinStyle(data));
            marker.bindTooltip(data.title, { direction: 'top', offset: [0, -8] });
            if (isAdmin) marker.on('click', () => select(data.ticket));
            else marker.bindPopup(() => popupContent(state.markers.get(data.ticket).data), { maxWidth: 280 });

            state.markers.set(data.ticket, { marker, data });
            if (!state.firstLoad) pulse(data);
        });

        if (state.firstLoad) growIn([...state.markers.values()].map(({ marker }) => marker));

        state.markers.forEach(({ marker }, ticket) => {
            if (seen.has(ticket)) return;
            pinLayer.removeLayer(marker);
            state.markers.delete(ticket);
            if (state.selected === ticket) clearSelection();
        });

        applyFilters();

        if (state.firstLoad && 'fitBounds' in root.dataset && pinLayer.getLayers().length) {
            map.fitBounds(pinLayer.getBounds(), { padding: [40, 40], maxZoom: 13 });
        }
    }

    function renderCounts(counts) {
        root.querySelectorAll('[data-live-count]').forEach((node) => {
            const value = counts[node.dataset.liveCount];
            if (value !== undefined) node.textContent = numberFormat.format(value);
        });
    }

    function renderActivity(events) {
        const list = root.querySelector('[data-live-feed]');
        if (!list) return;

        if (!events.length) {
            list.replaceChildren(element('li', 'px-4 py-6 text-center text-sm text-ink-700', 'Belum ada aktivitas.'));
            return;
        }

        list.replaceChildren(...events.map((event) => {
            const item = element('li', 'border-t border-line/70 first:border-t-0');
            const button = element('button', 'flex w-full gap-3 px-4 py-3 text-left hover:bg-paper');
            button.type = 'button';
            button.addEventListener('click', () => select(event.ticket, { pan: true }));

            const text = element('span', 'min-w-0 flex-1');
            const label = event.is_new ? 'Aduan baru' : (STATUS_LABELS[event.status] ?? event.status);
            const meta = element('span', 'block font-mono text-[10px] font-semibold uppercase tracking-wider', `${label} · ${timeAgo(event.at)}`);
            meta.style.color = event.color;
            text.append(
                meta,
                element('span', 'mt-0.5 block truncate text-sm font-semibold text-ink-900', event.title),
                element('span', 'block text-xs text-ink-700', `Kec. ${event.district}`),
            );

            const marker = dot(event.color);
            marker.classList.add('mt-1.5');
            button.append(marker, text);
            item.append(button);

            return item;
        }));
    }

    function renderCategories() {
        const select = root.querySelector('[data-category-filter]');
        if (!select) return;

        const categories = new Map();
        state.markers.forEach(({ data }) => categories.set(String(data.category.id), data.category.name));
        const options = [...categories.entries()].sort((a, b) => a[1].localeCompare(b[1], 'id'));
        const signature = options.map(([id]) => id).join(',');
        if (select.dataset.signature === signature) return;

        select.dataset.signature = signature;
        select.replaceChildren(new Option('Semua kategori', ''), ...options.map(([id, name]) => new Option(name, id)));
        select.value = categories.has(state.category) ? state.category : '';
        state.category = select.value;
    }

    function renderUpdated() {
        if (updatedLabel && state.generatedAt) updatedLabel.textContent = `diperbarui ${timeAgo(state.generatedAt)}`;
    }

    async function refresh() {
        clearTimeout(state.timer);

        try {
            const url = new URL(root.dataset.feedUrl, window.location.origin);
            if (state.range) url.searchParams.set('rentang', state.range);

            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const snapshot = await response.json();

            state.generatedAt = snapshot.generated_at;
            renderMarkers(snapshot.markers);
            renderCounts(snapshot.counts);
            renderActivity(snapshot.activity);
            renderCategories();
            applyFilters();
            renderUpdated();
            if (statusLabel) statusLabel.textContent = 'Langsung';
            root.dataset.liveState = 'ok';
            state.firstLoad = false;
        } catch (error) {
            if (statusLabel) statusLabel.textContent = 'Menyambung ulang…';
            root.dataset.liveState = 'error';
        } finally {
            if (!document.hidden) state.timer = setTimeout(refresh, POLL_INTERVAL_MS);
        }
    }

    root.querySelectorAll('[data-status-toggle]').forEach((button) => button.addEventListener('click', () => {
        const status = button.dataset.statusToggle;
        const pressed = button.getAttribute('aria-pressed') !== 'true';
        button.setAttribute('aria-pressed', String(pressed));
        if (pressed) state.statuses.add(status);
        else state.statuses.delete(status);
        applyFilters();
    }));

    root.querySelector('[data-status-all]')?.addEventListener('click', () => {
        root.querySelectorAll('[data-status-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', 'true');
            state.statuses.add(button.dataset.statusToggle);
        });
        applyFilters();
    });

    root.querySelectorAll('[data-range]').forEach((button) => button.addEventListener('click', () => {
        root.querySelectorAll('[data-range]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        state.range = button.dataset.range;
        refresh();
    }));

    root.querySelector('[data-category-filter]')?.addEventListener('change', (event) => {
        state.category = event.target.value;
        applyFilters();
    });

    root.querySelector('[data-overdue-filter]')?.addEventListener('change', (event) => {
        state.overdueOnly = event.target.checked;
        applyFilters();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(state.timer);
        else refresh();
    });

    // Dipicu dari luar (mis. titik cakrawala beranda) untuk menyorot satu tiket di peta.
    root.addEventListener('live-map:focus', (event) => {
        const entry = state.markers.get(event.detail.ticket);
        if (!entry) return;
        if (isAdmin) {
            select(event.detail.ticket, { pan: true });
            return;
        }
        map.once('moveend', () => {
            entry.marker.openPopup();
            pulse(entry.data);
        });
        map.flyTo(entry.marker.getLatLng(), Math.max(map.getZoom(), 14), { animate: !REDUCED_MOTION, duration: 1.1 });
    });

    setInterval(renderUpdated, 5000);
    refresh();
}

export function initLiveMaps() {
    document.querySelectorAll('[data-live-map]').forEach(initLiveMap);
}
