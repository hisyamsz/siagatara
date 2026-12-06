import Chart from 'chart.js/auto';

const chartInstances = new WeakMap();

function formatSlotLabel(localDatetime) {
    if (!localDatetime || localDatetime.length < 16) {
        return localDatetime || '';
    }

    const month = localDatetime.slice(5, 7);
    const day = localDatetime.slice(8, 10);
    const time = localDatetime.slice(11, 16);

    return `${day}/${month} ${time}`;
}

export function destroyTemperatureChart(canvas) {
    if (!canvas) {
        return;
    }

    const existing = chartInstances.get(canvas) || Chart.getChart(canvas);
    if (existing) {
        existing.destroy();
        chartInstances.delete(canvas);
    }
}

export function renderTemperatureChart(canvas, days) {
    if (!canvas) {
        return { min: null, max: null, count: 0 };
    }

    destroyTemperatureChart(canvas);

    const points = [];
    (days || []).forEach((day) => {
        (day.forecasts || []).forEach((slot) => {
            points.push({
                label: formatSlotLabel(slot.local_datetime),
                temp: Number(slot.temperature_c),
            });
        });
    });

    if (points.length === 0) {
        return { min: null, max: null, count: 0 };
    }

    const temps = points.map((p) => p.temp);
    const min = Math.min(...temps);
    const max = Math.max(...temps);

    const chart = new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: points.map((p) => p.label),
            datasets: [
                {
                    label: 'Suhu (°C)',
                    data: temps,
                    borderColor: '#1B5675',
                    backgroundColor: 'rgba(27, 86, 117, 0.10)',
                    borderWidth: 2,
                    pointRadius: 2.5,
                    pointHoverRadius: 4.5,
                    pointBackgroundColor: '#1B5675',
                    tension: 0.25,
                    fill: true,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    backgroundColor: '#16212A',
                    titleFont: { family: "'JetBrains Mono', monospace", size: 11 },
                    bodyFont: { family: "'JetBrains Mono', monospace", size: 12 },
                    padding: 8,
                    cornerRadius: 4,
                    callbacks: {
                        label: (ctx) => ` ${ctx.parsed.y}°C`,
                    },
                },
            },
            scales: {
                x: {
                    grid: {
                        color: '#CFD6D2',
                        lineWidth: 0.5,
                    },
                    ticks: {
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 8,
                        color: '#475866',
                        font: { family: "'JetBrains Mono', monospace", size: 10 },
                    },
                },
                y: {
                    suggestedMin: min - 2,
                    suggestedMax: max + 2,
                    grid: {
                        color: '#CFD6D2',
                        lineWidth: 0.5,
                    },
                    ticks: {
                        color: '#475866',
                        font: { family: "'JetBrains Mono', monospace", size: 11 },
                        callback: (value) => `${value}°`,
                    },
                },
            },
        },
    });

    chartInstances.set(canvas, chart);

    return { min, max, count: points.length };
}
