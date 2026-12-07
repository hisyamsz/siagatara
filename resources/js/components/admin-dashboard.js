import {
    renderDailyTrendChart,
    renderMagnitudeChart,
    renderReportsDoughnutChart,
} from './admin-charts';

const BANNER_TONES = {
    success: 'rounded-md border border-semantic-verified/30 bg-semantic-verified-tint px-4 py-3 text-label text-semantic-verified-ink',
    partial: 'rounded-md border border-semantic-nowcast-border bg-semantic-nowcast-bg px-4 py-3 text-label text-semantic-nowcast-ink',
    failed: 'rounded-md border border-semantic-seismic/30 bg-semantic-seismic-tint px-4 py-3 text-label text-semantic-seismic-ink',
};

function formatWibTime(isoString) {
    if (!isoString) {
        return '—';
    }

    try {
        const formatted = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(new Date(isoString));

        return `${formatted} WIB`;
    } catch {
        return isoString;
    }
}

function updateKpiStrip(root, kpis) {
    if (!kpis) {
        return;
    }

    const setText = (key, value) => {
        const el = root.querySelector(`[data-kpi="${key}"]`);
        if (el) {
            el.textContent = value;
        }
    };

    setText('total_earthquakes', Number(kpis.total_earthquakes ?? 0).toLocaleString('id-ID'));
    setText('earthquakes_last_24h', `+${Number(kpis.earthquakes_last_24h ?? 0)}`);
    setText('active_nowcast_alerts', Number(kpis.active_nowcast_alerts ?? 0).toLocaleString('id-ID'));
    setText('active_nowcast_provinces', String(Number(kpis.active_nowcast_provinces ?? 0)));
    setText('reports_pending', String(Number(kpis.reports_pending ?? 0)));
    setText('reports_verified', String(Number(kpis.reports_verified ?? 0)));
    setText('reports_total', String(Number(kpis.reports_total ?? 0)));
    setText('sync_success_rate', `${Number(kpis.sync_success_rate ?? 0).toFixed(1)}%`);
    setText('sync_success_count', String(Number(kpis.sync_success_count ?? 0)));
    setText('sync_failed_count', String(Number(kpis.sync_failed_count ?? 0)));
}

function renderSyncBanner(banner, payload) {
    if (!banner) {
        return;
    }

    banner.className = BANNER_TONES[payload.overall_status] || BANNER_TONES.failed;
    banner.replaceChildren();

    const title = document.createElement('p');
    title.className = 'font-semibold';
    title.textContent = payload.message || 'Proses sinkronisasi selesai.';

    const logs = Array.isArray(payload.logs) ? payload.logs : [];
    const logParts = logs.map((log) => {
        const http = log.http_status ? `HTTP ${log.http_status}` : 'HTTP —';
        return `${log.source_label}: ${log.status_label} (${http}, ${log.duration_ms} ms)`;
    });

    const meta = document.createElement('p');
    meta.className = 'mt-1 font-mono text-telemetry font-telemetry';
    const wib = formatWibTime(payload.synced_at);
    const totalMs = `${payload.duration_ms ?? 0} ms`;
    meta.textContent = [`Selesai ${wib} (${totalMs})`, ...logParts].join(' · ');

    banner.append(title, meta);
}

function buildHttpErrorMessage(status) {
    if (status === 419) {
        return 'Sesi halaman telah kedaluwarsa (HTTP 419). Muat ulang halaman lalu coba kembali.';
    }

    if (status === 403) {
        return 'Akses ditolak untuk menjalankan sinkronisasi BMKG (HTTP 403).';
    }

    return `Sinkronisasi BMKG gagal diproses oleh server aplikasi (HTTP ${status}).`;
}

function updateToggleState(buttons, activeAttr, activeValue) {
    buttons.forEach((btn) => {
        const isActive = btn.getAttribute(activeAttr) === String(activeValue);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        btn.classList.toggle('bg-bg-surface', isActive);
        btn.classList.toggle('text-text-primary', isActive);
        btn.classList.toggle('text-text-secondary', !isActive);
    });
}

function setSyncLoadingState(controls, isLoading) {
    controls.button.disabled = isLoading;
    controls.spinner?.classList.toggle('hidden', !isLoading);
    if (controls.label) {
        controls.label.textContent = isLoading ? 'Menyinkronkan...' : 'Sync All BMKG';
    }
}

async function postAdminSync(syncUrl, csrfToken) {
    const startedAt = performance.now();
    const response = await fetch(syncUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({ source: 'all' }),
    });

    const elapsedMs = Math.max(1, Math.round(performance.now() - startedAt));
    if (!response.ok) {
        return {
            ok: false,
            payload: {
                overall_status: 'failed',
                message: buildHttpErrorMessage(response.status),
                synced_at: new Date().toISOString(),
                duration_ms: elapsedMs,
                logs: [],
            },
        };
    }

    return { ok: true, payload: await response.json() };
}

function bindToggleControls(root, state, onDoughnutChange, onTrendChange) {
    const doughnutButtons = Array.from(root.querySelectorAll('[data-doughnut-mode]'));
    const trendButtons = Array.from(root.querySelectorAll('[data-trend-days]'));

    doughnutButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-doughnut-mode');
            if (!mode || mode === state.doughnutMode) {
                return;
            }
            state.doughnutMode = mode;
            updateToggleState(doughnutButtons, 'data-doughnut-mode', mode);
            onDoughnutChange();
        });
    });

    trendButtons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const days = Number(btn.getAttribute('data-trend-days'));
            if (!days || days === state.trendDays) {
                return;
            }
            state.trendDays = days;
            updateToggleState(trendButtons, 'data-trend-days', days);
            await onTrendChange(days);
        });
    });
}

function bindSyncAction(controls, syncUrl, csrfToken, onSynced) {
    if (!controls.button || !syncUrl) {
        return;
    }

    controls.button.addEventListener('click', async () => {
        setSyncLoadingState(controls, true);
        try {
            const result = await postAdminSync(syncUrl, csrfToken);
            renderSyncBanner(controls.banner, result.payload);
            if (result.ok) {
                await onSynced();
            }
        } catch {
            renderSyncBanner(controls.banner, {
                overall_status: 'failed',
                message: 'Gagal menghubungi server aplikasi saat menjalankan sinkronisasi BMKG.',
                synced_at: new Date().toISOString(),
                duration_ms: 0,
                logs: [],
            });
        } finally {
            setSyncLoadingState(controls, false);
        }
    });
}

export function initAdminDashboards() {
    const root = document.querySelector('[data-admin-dashboard]');
    if (!root) {
        return;
    }

    const statsUrl = root.getAttribute('data-stats-url');
    const syncUrl = root.getAttribute('data-sync-url');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const state = { doughnutMode: 'category', trendDays: 14, latestSummary: null };
    const elements = {
        magnitude: root.querySelector('[data-chart="magnitude"]'),
        doughnut: root.querySelector('[data-chart="reports-doughnut"]'),
        doughnutLegend: root.querySelector('[data-doughnut-legend]'),
        doughnutTotal: root.querySelector('[data-doughnut-total]'),
        trend: root.querySelector('[data-chart="daily-trend"]'),
    };

    const renderDoughnut = () => {
        const charts = state.latestSummary?.charts;
        if (!charts) {
            return;
        }
        const items = state.doughnutMode === 'status' ? charts.reports_by_status : charts.reports_by_category;
        renderReportsDoughnutChart(elements.doughnut, elements.doughnutLegend, elements.doughnutTotal, items);
    };

    const loadSummary = async (days = state.trendDays) => {
        if (!statsUrl) {
            return;
        }
        const response = await fetch(`${statsUrl}?days=${days}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }
        const json = await response.json();
        state.latestSummary = json.data || null;
        if (!state.latestSummary) {
            return;
        }

        updateKpiStrip(root, state.latestSummary.kpis);
        renderMagnitudeChart(elements.magnitude, state.latestSummary.charts?.magnitude_distribution);
        renderDoughnut();
        renderDailyTrendChart(elements.trend, state.latestSummary.charts?.daily_trend?.series);
    };

    const syncControls = {
        button: root.querySelector('[data-sync-button]'),
        spinner: root.querySelector('[data-sync-spinner]'),
        label: root.querySelector('[data-sync-label]'),
        banner: root.querySelector('[data-sync-banner]'),
    };

    bindToggleControls(root, state, renderDoughnut, loadSummary);
    bindSyncAction(syncControls, syncUrl, csrfToken, () => loadSummary(state.trendDays));
    loadSummary(state.trendDays);
}
