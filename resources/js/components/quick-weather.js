import { escapeHtml } from './utils';

export function initQuickWeatherCards() {
    const cards = document.querySelectorAll('[data-quick-weather]');

    cards.forEach(async (card) => {
        if (card.dataset.cached === 'true') {
            return;
        }

        const apiUrl = card.dataset.apiUrl;
        const body = card.querySelector('[data-quick-weather-body]');
        if (!apiUrl || !body) {
            return;
        }

        try {
            const response = await fetch(apiUrl, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            const current = payload?.data?.current;

            if (!current) {
                throw new Error('Empty current weather');
            }

            const iconHtml = current.icon_url
                ? `<img src="${escapeHtml(current.icon_url)}" alt="${escapeHtml(current.weather_desc)}" class="h-10 w-10 shrink-0">`
                : '';

            const staleBanner = payload?.data?.is_stale
                ? '<p class="mt-2 font-mono text-telemetry text-semantic-nowcast-ink">Menampilkan data cache sementara</p>'
                : '';

            body.innerHTML = `
                <div class="flex items-center justify-between gap-4 rounded-sm bg-shell-dark p-3.5 text-text-on-dark">
                    <div class="flex items-center gap-3">
                        ${iconHtml}
                        <div>
                            <p class="font-mono text-headline font-semibold font-telemetry">${escapeHtml(current.temperature_c ?? '-')}°C</p>
                            <p class="text-label font-normal text-text-on-dark-muted">${escapeHtml(current.weather_desc ?? 'Prakiraan tersedia')}</p>
                        </div>
                    </div>
                    <div class="text-right font-mono text-telemetry font-telemetry text-text-on-dark-muted">
                        <p>Kelembapan ${escapeHtml(current.humidity_pct ?? '-')}%</p>
                        <p class="mt-0.5">Angin ${escapeHtml(current.wind_speed_kmh ?? '-')} km/j ${escapeHtml(current.wind_direction ?? '')}</p>
                    </div>
                </div>
                ${staleBanner}
            `;
        } catch {
            body.innerHTML = `
                <div class="rounded-sm border border-border-hairline bg-bg-subtle p-3.5 text-label text-text-secondary">
                    Prakiraan cuaca cepat belum tersedia saat ini. Klik <strong>Lihat Prakiraan</strong> untuk membuka halaman cuaca.
                </div>
            `;
        }
    });
}
