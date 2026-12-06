import L from 'leaflet';

function createCitizenMarkerIcon() {
    return L.divIcon({
        className: 'siagatara-marker-icon',
        html: '<div style="width:20px;height:20px;border-radius:4px;background:#384B96;border:2px solid #FFFFFF;display:flex;align-items:center;justify-content:center;"><span style="width:6px;height:6px;border-radius:2px;background:#FFFFFF;"></span></div>',
        iconSize: [20, 20],
        iconAnchor: [10, 10],
    });
}

function parsePinConfig(container) {
    try {
        return JSON.parse(container.dataset.pinPicker || '{}');
    } catch {
        return null;
    }
}

function hasValidCoords(lat, lng) {
    return lat !== null && lat !== '' && lng !== null && lng !== ''
        && !Number.isNaN(Number(lat)) && !Number.isNaN(Number(lng));
}

function resolveInitialView(config) {
    if (hasValidCoords(config.initialLat, config.initialLng)) {
        return { center: [Number(config.initialLat), Number(config.initialLng)], zoom: 13 };
    }

    if (config.epicenter?.lat !== undefined && config.epicenter?.lng !== undefined) {
        return { center: [Number(config.epicenter.lat), Number(config.epicenter.lng)], zoom: 9 };
    }

    return { center: [Number(config.centerLat ?? -2.5), Number(config.centerLng ?? 118.0)], zoom: Number(config.zoom ?? 5) };
}

function addEpicenterMarker(map, epicenter) {
    if (epicenter?.lat === undefined || epicenter?.lng === undefined) {
        return;
    }

    L.circleMarker([Number(epicenter.lat), Number(epicenter.lng)], {
        radius: 8,
        color: '#FFFFFF',
        weight: 2,
        fillColor: '#C93524',
        fillOpacity: 0.9,
    })
        .bindTooltip(`Episenter Acuan: ${epicenter.label || 'Gempa BMKG'}`, {
            direction: 'top',
            offset: [0, -8],
        })
        .addTo(map);
}

function bindGeolocationButton(geoBtn, statusEl, onPosition) {
    if (!geoBtn) {
        return;
    }

    geoBtn.addEventListener('click', () => {
        if (!navigator.geolocation) {
            if (statusEl) {
                statusEl.textContent = 'Peramban tidak mendukung geolokasi. Klik langsung pada peta.';
            }
            return;
        }

        if (statusEl) {
            statusEl.textContent = 'Mengambil koordinat perangkat...';
        }

        navigator.geolocation.getCurrentPosition(
            (position) => onPosition(position.coords.latitude, position.coords.longitude, true),
            () => {
                if (statusEl) {
                    statusEl.textContent = 'Izin lokasi ditolak atau gagal. Klik langsung pada peta untuk menentukan titik.';
                }
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    });
}

function initSinglePinPicker(container) {
    if (container.dataset.initialized === 'true') {
        return;
    }
    container.dataset.initialized = 'true';

    const config = parsePinConfig(container);
    const mapEl = container.querySelector('[data-pin-map]');
    const latInput = config ? document.getElementById(config.latInputId || 'report-latitude') : null;
    const lngInput = config ? document.getElementById(config.lngInputId || 'report-longitude') : null;

    if (!config || !mapEl || !latInput || !lngInput) {
        return;
    }

    const statusEl = container.querySelector('[data-pin-status]');
    const geoBtn = container.querySelector('[data-geolocate-btn]');
    const { center, zoom } = resolveInitialView(config);
    const map = L.map(mapEl, { zoomControl: true, scrollWheelZoom: true }).setView(center, zoom);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(map);

    addEpicenterMarker(map, config.epicenter);

    let marker = null;
    const placePin = (lat, lng, shouldPan = false) => {
        const fixedLat = Number(lat).toFixed(6);
        const fixedLng = Number(lng).toFixed(6);
        latInput.value = fixedLat;
        lngInput.value = fixedLng;

        if (marker) {
            marker.setLatLng([Number(fixedLat), Number(fixedLng)]);
        } else {
            marker = L.marker([Number(fixedLat), Number(fixedLng)], {
                icon: createCitizenMarkerIcon(),
                draggable: true,
            }).bindTooltip('Titik Laporan Terpilih', { direction: 'top', offset: [0, -10] }).addTo(map);

            marker.on('dragend', (event) => {
                const pos = event.target.getLatLng();
                placePin(pos.lat, pos.lng, false);
            });
        }

        if (shouldPan) {
            map.setView([Number(fixedLat), Number(fixedLng)], Math.max(map.getZoom(), 13));
        }

        if (statusEl) {
            statusEl.textContent = `Titik terpilih: ${fixedLat}, ${fixedLng}`;
        }
    };

    if (hasValidCoords(config.initialLat, config.initialLng)) {
        placePin(Number(config.initialLat), Number(config.initialLng), false);
    }

    map.on('click', (event) => placePin(event.latlng.lat, event.latlng.lng, false));
    bindGeolocationButton(geoBtn, statusEl, placePin);
}

export function initPinPickers() {
    document.querySelectorAll('[data-pin-picker]').forEach(initSinglePinPicker);
}
