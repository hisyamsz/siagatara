import L from 'leaflet';
import { escapeHtml, magnitudeColor } from './utils';

const INDONESIA_CENTER = [-2.5, 118.0];
const INDONESIA_ZOOM = 5;

function categoryIconSvg(category) {
    switch (category) {
        case 'banjir':
            return '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#FFFFFF" stroke-width="1.6"><path d="M2 10.5c1.3 0 1.8-.9 3-.9s1.7.9 3 .9 1.8-.9 3-.9 1.7.9 3 .9" stroke-linecap="round"/><path d="M8 2.5s3 3.2 3 5a3 3 0 1 1-6 0c0-1.8 3-5 3-5Z"/></svg>';
        case 'angin_kencang':
            return '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#FFFFFF" stroke-width="1.6"><path d="M2.5 6.5h8.2a1.8 1.8 0 1 0-1.8-1.8M2.5 9.5h10a1.8 1.8 0 1 1-1.8 1.8" stroke-linecap="round"/></svg>';
        case 'hujan_ekstrem':
            return '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#FFFFFF" stroke-width="1.6"><path d="M4.2 9.5h7.6a2.1 2.1 0 0 0 .3-4.2A3.2 3.2 0 0 0 5.8 4.4a2.6 2.6 0 0 0-1.6 5.1Z"/><path d="M6 11.5l-.8 2M9 11.5l-.8 2M12 11.5l-.8 2" stroke-linecap="round"/></svg>';
        case 'longsor':
            return '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#FFFFFF" stroke-width="1.6"><path d="M2 13L7.5 4.5l3 4 3.5-2V13H2Z" stroke-linejoin="round"/></svg>';
        case 'gempa':
        default:
            return '<svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="#FFFFFF" stroke-width="1.6"><path d="M1.5 8h2.6l1.7-4.2L8.2 12l1.8-5.5L11.5 8h3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }
}

function buildEarthquakePopup(eq) {
    const color = magnitudeColor(Number(eq.magnitude));
    const reportsBadge = eq.verified_reports_count > 0
        ? `<span style="display:inline-block;margin-top:6px;padding:2px 6px;border-radius:4px;background:#EBEEF9;color:#384B96;font-size:11px;font-weight:600;">${escapeHtml(eq.verified_reports_count)} laporan warga terverifikasi</span>`
        : '';

    return `
        <div style="padding:12px;min-width:220px;max-width:260px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:4px;background:${color};color:#FFFFFF;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600;">M ${escapeHtml(Number(eq.magnitude).toFixed(1))}</span>
                <span style="font-family:'JetBrains Mono',monospace;font-size:11px;color:#475866;">Kedalaman ${escapeHtml(eq.depth_km ?? '-')} km</span>
            </div>
            <p style="margin:0;font-size:13px;font-weight:600;color:#16212A;line-height:1.35;">${escapeHtml(eq.region)}</p>
            <p style="margin:4px 0 0;font-family:'JetBrains Mono',monospace;font-size:11px;color:#475866;">${escapeHtml(eq.occurred_at_wib)}</p>
            ${reportsBadge}
            <div style="margin-top:8px;padding-top:8px;border-top:1px solid #CFD6D2;">
                <a href="${escapeHtml(eq.detail_url)}" style="font-size:12px;font-weight:600;color:#1B5675;text-decoration:none;">Lihat Detail Gempa &rarr;</a>
            </div>
        </div>
    `;
}

function buildReportPopup(report) {
    return `
        <div style="padding:12px;min-width:220px;max-width:260px;">
            <div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">
                <span style="padding:2px 6px;border-radius:4px;background:#EBEEF9;color:#384B96;font-size:11px;font-weight:600;">${escapeHtml(report.category_label)}</span>
                <span style="padding:2px 6px;border-radius:4px;background:#ECEFE9;color:#16212A;font-size:11px;font-weight:600;">Dampak ${escapeHtml(report.severity_label)}</span>
            </div>
            <p style="margin:0;font-size:13px;font-weight:600;color:#16212A;">${escapeHtml(report.location_name)}</p>
            <p style="margin:4px 0 0;font-size:12px;color:#475866;line-height:1.4;">${escapeHtml(report.description)}</p>
            <p style="margin:6px 0 0;font-family:'JetBrains Mono',monospace;font-size:11px;color:#475866;">${escapeHtml(report.timestamp_wib)}</p>
        </div>
    `;
}

export function initHomeMaps() {
    document.querySelectorAll('[data-home-map]').forEach((wrapper) => {
        const canvas = wrapper.querySelector('[data-home-map-canvas]');
        if (!canvas || wrapper.dataset.initialized === 'true') {
            return;
        }
        wrapper.dataset.initialized = 'true';

        let earthquakes = [];
        let reports = [];
        try {
            earthquakes = JSON.parse(wrapper.dataset.earthquakes || '[]');
            reports = JSON.parse(wrapper.dataset.reports || '[]');
        } catch {
            earthquakes = [];
            reports = [];
        }

        const highlightId = Number(wrapper.dataset.highlightId || 0);

        const map = L.map(canvas, {
            center: INDONESIA_CENTER,
            zoom: INDONESIA_ZOOM,
            minZoom: 4,
            maxZoom: 16,
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        const earthquakeLayer = L.layerGroup().addTo(map);
        const reportLayer = L.layerGroup().addTo(map);

        let highlightMarker = null;

        earthquakes.forEach((eq) => {
            if (!Number.isFinite(eq.latitude) || !Number.isFinite(eq.longitude)) {
                return;
            }
            const color = magnitudeColor(Number(eq.magnitude));
            const isHighlight = highlightId > 0 && Number(eq.id) === highlightId;
            const size = isHighlight ? 22 : (eq.magnitude >= 5.5 ? 18 : 14);

            const icon = L.divIcon({
                className: 'siagatara-marker-icon',
                iconSize: [size, size],
                iconAnchor: [size / 2, size / 2],
                html: `<span style="display:block;width:${size}px;height:${size}px;border-radius:999px;background:${color};border:2px solid #FFFFFF;box-shadow:0 0 0 1px ${color};"></span>`,
            });

            const marker = L.marker([eq.latitude, eq.longitude], { icon })
                .bindPopup(buildEarthquakePopup(eq))
                .addTo(earthquakeLayer);

            if (isHighlight) {
                L.circle([eq.latitude, eq.longitude], {
                    radius: 45000,
                    color,
                    weight: 1,
                    fillColor: color,
                    fillOpacity: 0.14,
                }).addTo(earthquakeLayer);

                highlightMarker = { marker, eq };
            }
        });

        reports.forEach((report) => {
            if (!Number.isFinite(report.latitude) || !Number.isFinite(report.longitude)) {
                return;
            }

            const icon = L.divIcon({
                className: 'siagatara-marker-icon',
                iconSize: [24, 24],
                iconAnchor: [12, 12],
                html: `<span style="display:flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:4px;background:#384B96;border:1.5px solid #FFFFFF;">${categoryIconSvg(report.category)}</span>`,
            });

            L.marker([report.latitude, report.longitude], { icon })
                .bindPopup(buildReportPopup(report))
                .addTo(reportLayer);
        });

        if (highlightMarker) {
            map.setView([highlightMarker.eq.latitude, highlightMarker.eq.longitude], 6);
            highlightMarker.marker.openPopup();
        }

        const card = wrapper.closest('div.rounded-md');
        const eqToggle = card?.querySelector('[data-map-toggle="earthquakes"]');
        const repToggle = card?.querySelector('[data-map-toggle="reports"]');
        const resetBtn = card?.querySelector('[data-map-reset]');

        eqToggle?.addEventListener('click', () => {
            const active = eqToggle.getAttribute('aria-pressed') === 'true';
            if (active) {
                map.removeLayer(earthquakeLayer);
                eqToggle.setAttribute('aria-pressed', 'false');
                eqToggle.classList.remove('bg-shell-dark', 'text-text-on-dark', 'border-shell-dark');
                eqToggle.classList.add('bg-bg-subtle', 'text-text-secondary', 'border-border-hairline');
            } else {
                map.addLayer(earthquakeLayer);
                eqToggle.setAttribute('aria-pressed', 'true');
                eqToggle.classList.remove('bg-bg-subtle', 'text-text-secondary', 'border-border-hairline');
                eqToggle.classList.add('bg-shell-dark', 'text-text-on-dark', 'border-shell-dark');
            }
        });

        repToggle?.addEventListener('click', () => {
            const active = repToggle.getAttribute('aria-pressed') === 'true';
            if (active) {
                map.removeLayer(reportLayer);
                repToggle.setAttribute('aria-pressed', 'false');
                repToggle.classList.remove('bg-semantic-citizen', 'text-white', 'border-semantic-citizen');
                repToggle.classList.add('bg-bg-subtle', 'text-text-secondary', 'border-border-hairline');
            } else {
                map.addLayer(reportLayer);
                repToggle.setAttribute('aria-pressed', 'true');
                repToggle.classList.remove('bg-bg-subtle', 'text-text-secondary', 'border-border-hairline');
                repToggle.classList.add('bg-semantic-citizen', 'text-white', 'border-semantic-citizen');
            }
        });

        resetBtn?.addEventListener('click', () => {
            map.setView(INDONESIA_CENTER, INDONESIA_ZOOM);
        });
    });
}
