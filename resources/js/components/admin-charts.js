import Chart from 'chart.js/auto';

const chartInstances = new WeakMap();

const MONO_FONT = "'JetBrains Mono', monospace";
const SANS_FONT = "'Inter', sans-serif";
const MAGNITUDE_COLORS = ['#1B6B46', '#1B5675', '#A8620B', '#C93524'];

const DOUGHNUT_COLOR_MAP = {
    gempa: '#C93524',
    banjir: '#1B5675',
    angin_kencang: '#A8620B',
    hujan_ekstrem: '#384B96',
    longsor: '#475866',
    pending: '#A8620B',
    verified: '#1B6B46',
    rejected: '#C93524',
    resolved: '#475866',
};

function destroyChart(canvas) {
    if (!canvas) {
        return;
    }

    const existing = chartInstances.get(canvas) || Chart.getChart(canvas);
    if (existing) {
        existing.destroy();
        chartInstances.delete(canvas);
    }
}

function buildTooltipStyle(titleFontFamily = MONO_FONT, extra = {}) {
    return {
        backgroundColor: '#16212A',
        titleFont: { family: titleFontFamily, size: 11 },
        bodyFont: { family: MONO_FONT, size: 12 },
        padding: 8,
        cornerRadius: 4,
        ...extra,
    };
}

function buildCartesianScales(xConfig) {
    return {
        x: xConfig,
        y: {
            beginAtZero: true,
            grid: { color: '#CFD6D2', lineWidth: 0.5 },
            ticks: {
                precision: 0,
                color: '#475866',
                font: { family: MONO_FONT, size: 11 },
            },
        },
    };
}

function createChart(canvas, config) {
    destroyChart(canvas);
    const chart = new Chart(canvas.getContext('2d'), config);
    chartInstances.set(canvas, chart);
    return chart;
}

function renderDoughnutLegend(legendEl, list) {
    if (!legendEl) {
        return;
    }

    legendEl.replaceChildren();
    list.forEach((item) => {
        const li = document.createElement('li');
        li.className = 'flex items-center justify-between gap-2 text-label';

        const left = document.createElement('span');
        left.className = 'flex min-w-0 items-center gap-2 text-text-primary';

        const swatch = document.createElement('span');
        swatch.className = 'h-2.5 w-2.5 shrink-0 rounded-sm';
        swatch.style.backgroundColor = DOUGHNUT_COLOR_MAP[item.key] || '#475866';

        const label = document.createElement('span');
        label.className = 'truncate';
        label.textContent = item.label;
        left.append(swatch, label);

        const right = document.createElement('span');
        right.className = 'shrink-0 font-mono text-telemetry font-telemetry text-text-secondary';
        right.textContent = `${Number(item.count ?? 0)} (${Number(item.percentage ?? 0).toFixed(1)}%)`;

        li.append(left, right);
        legendEl.append(li);
    });
}

function buildTrendDatasets(points) {
    const shared = { borderWidth: 2, pointRadius: 3, pointHoverRadius: 5, tension: 0.2, fill: false };

    return [
        {
            ...shared,
            label: 'Gempa BMKG',
            data: points.map((p) => Number(p.earthquakes_count ?? 0)),
            borderColor: '#C93524',
            backgroundColor: 'rgba(201, 53, 36, 0.08)',
            pointBackgroundColor: '#C93524',
        },
        {
            ...shared,
            label: 'Laporan Warga',
            data: points.map((p) => Number(p.reports_count ?? 0)),
            borderColor: '#384B96',
            backgroundColor: 'rgba(56, 75, 150, 0.08)',
            pointBackgroundColor: '#384B96',
        },
    ];
}

export function renderMagnitudeChart(canvas, buckets) {
    if (!canvas) {
        return;
    }

    const items = Array.isArray(buckets) ? buckets : [];
    const labels = items.map((item) => item.label);

    createChart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Jumlah Gempa',
                data: items.map((item) => Number(item.count ?? 0)),
                backgroundColor: labels.map((_, idx) => MAGNITUDE_COLORS[idx] || '#1B5675'),
                borderRadius: 4,
                maxBarThickness: 48,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: buildTooltipStyle(MONO_FONT, { callbacks: { label: (ctx) => ` ${ctx.parsed.y} gempa` } }),
            },
            scales: buildCartesianScales({
                grid: { display: false },
                ticks: { color: '#16212A', font: { family: MONO_FONT, size: 11, weight: '600' } },
            }),
        },
    });
}

export function renderReportsDoughnutChart(canvas, legendEl, totalEl, items) {
    if (!canvas) {
        return;
    }

    const list = Array.isArray(items) ? items : [];
    const total = list.reduce((sum, item) => sum + Number(item.count ?? 0), 0);
    const hasData = total > 0;

    if (totalEl) {
        totalEl.textContent = total.toLocaleString('id-ID');
    }
    renderDoughnutLegend(legendEl, list);

    createChart(canvas, {
        type: 'doughnut',
        data: {
            labels: hasData ? list.map((item) => item.label) : ['Belum ada laporan'],
            datasets: [{
                data: hasData ? list.map((item) => Number(item.count ?? 0)) : [1],
                backgroundColor: hasData ? list.map((item) => DOUGHNUT_COLOR_MAP[item.key] || '#475866') : ['#ECEFE9'],
                borderColor: '#FFFFFF',
                borderWidth: 2,
                hoverOffset: hasData ? 4 : 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: { display: false },
                tooltip: buildTooltipStyle(SANS_FONT, {
                    enabled: hasData,
                    callbacks: {
                        label: (ctx) => ` ${ctx.parsed} laporan (${Number(list[ctx.dataIndex]?.percentage ?? 0).toFixed(1)}%)`,
                    },
                }),
            },
        },
    });
}

export function renderDailyTrendChart(canvas, series) {
    if (!canvas) {
        return;
    }

    const points = Array.isArray(series) ? series : [];

    createChart(canvas, {
        type: 'line',
        data: {
            labels: points.map((p) => p.label),
            datasets: buildTrendDatasets(points),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        color: '#16212A',
                        font: { family: SANS_FONT, size: 12, weight: '600' },
                    },
                },
                tooltip: buildTooltipStyle(MONO_FONT),
            },
            scales: buildCartesianScales({
                grid: { color: '#CFD6D2', lineWidth: 0.5 },
                ticks: {
                    color: '#475866',
                    maxRotation: 0,
                    autoSkip: true,
                    maxTicksLimit: 10,
                    font: { family: MONO_FONT, size: 10 },
                },
            }),
        },
    });
}
