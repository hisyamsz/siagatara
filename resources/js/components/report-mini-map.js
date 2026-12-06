import L from 'leaflet';

export function initReportMiniMaps() {
    document.querySelectorAll('[data-report-mini-map]').forEach((el) => {
        if (el.dataset.initialized === 'true') {
            return;
        }
        el.dataset.initialized = 'true';

        let config = {};
        try {
            config = JSON.parse(el.dataset.reportMiniMap || '{}');
        } catch {
            return;
        }

        const lat = Number(config.lat);
        const lng = Number(config.lng);

        if (Number.isNaN(lat) || Number.isNaN(lng)) {
            return;
        }

        const map = L.map(el, {
            zoomControl: true,
            scrollWheelZoom: false,
            dragging: true,
        }).setView([lat, lng], 13);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap',
        }).addTo(map);

        const icon = L.divIcon({
            className: 'siagatara-marker-icon',
            html: '<div style="width:18px;height:18px;border-radius:4px;background:#384B96;border:2px solid #FFFFFF;"></div>',
            iconSize: [18, 18],
            iconAnchor: [9, 9],
        });

        L.marker([lat, lng], { icon })
            .bindTooltip(config.label || 'Titik Laporan Warga', {
                direction: 'top',
                offset: [0, -8],
            })
            .addTo(map);
    });
}
