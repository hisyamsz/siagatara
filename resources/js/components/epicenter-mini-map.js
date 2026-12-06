import L from 'leaflet';
import { escapeHtml, magnitudeColor } from './utils';

export function initEpicenterMiniMaps() {
    document.querySelectorAll('[data-epicenter-map]').forEach((wrapper) => {
        const canvas = wrapper.querySelector('[data-epicenter-map-canvas]');
        if (!canvas || wrapper.dataset.initialized === 'true') {
            return;
        }
        wrapper.dataset.initialized = 'true';

        const lat = Number(wrapper.dataset.lat);
        const lng = Number(wrapper.dataset.lng);
        const magnitude = Number(wrapper.dataset.magnitude || 0);
        const region = wrapper.dataset.region || 'Episenter Gempa';
        const depth = wrapper.dataset.depth || '-';

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        const color = magnitudeColor(magnitude);

        const map = L.map(canvas, {
            center: [lat, lng],
            zoom: 7,
            minZoom: 4,
            maxZoom: 15,
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        const icon = L.divIcon({
            className: 'siagatara-marker-icon',
            iconSize: [24, 24],
            iconAnchor: [12, 12],
            html: `<span style="display:block;width:24px;height:24px;border-radius:999px;background:${color};border:2.5px solid #FFFFFF;box-shadow:0 0 0 1.5px ${color};"></span>`,
        });

        L.circle([lat, lng], {
            radius: 35000,
            color,
            weight: 1,
            fillColor: color,
            fillOpacity: 0.12,
        }).addTo(map);

        const marker = L.marker([lat, lng], { icon }).addTo(map);
        marker.bindPopup(`
            <div style="padding:10px 12px;min-width:190px;">
                <p style="margin:0;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600;color:${color};">M ${magnitude.toFixed(1)} · Kedalaman ${escapeHtml(depth)} km</p>
                <p style="margin:4px 0 0;font-size:12px;font-weight:600;color:#16212A;">${escapeHtml(region)}</p>
            </div>
        `).openPopup();
    });
}
