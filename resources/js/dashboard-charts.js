import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Warna dari token @theme agar grafik ikut DESIGN.md. */
function token(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();
}

function fade(hex, alpha) {
    const value = parseInt(hex.replace('#', ''), 16);
    return `rgb(${(value >> 16) & 255} ${(value >> 8) & 255} ${value & 255} / ${alpha})`;
}

const SPARK_TONES = { slate: 'primary-600', green: 'status-selesai', violet: 'status-eskalasi', red: 'status-ditolak', amber: 'status-pending', blue: 'status-diproses' };

function trendChart(canvas, daily) {
    const primary = token('primary-600');
    const done = token('status-selesai');
    const area = (context, color) => {
        const { ctx, chartArea } = context.chart;
        if (!chartArea) return 'transparent';
        const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
        gradient.addColorStop(0, fade(color, 0.22));
        gradient.addColorStop(1, fade(color, 0));
        return gradient;
    };

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: daily.labels,
            datasets: [
                { label: 'Masuk', data: daily.masuk, borderColor: primary, backgroundColor: (context) => area(context, primary), fill: true },
                { label: 'Selesai', data: daily.selesai, borderColor: done, backgroundColor: (context) => area(context, done), fill: true },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            elements: { line: { tension: 0.35, borderWidth: 2 }, point: { radius: 0, hoverRadius: 4 } },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 8, color: token('ink-500') } },
                y: { beginAtZero: true, ticks: { precision: 0, color: token('ink-500') }, grid: { color: token('border') }, border: { display: false } },
            },
        },
    });
}

function statusChart(canvas, status) {
    return new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: status.labels,
            datasets: [{ data: Object.values(status.values), backgroundColor: status.colors, borderColor: '#fff', borderWidth: 3, hoverOffset: 6 }],
        },
        options: { cutout: '72%', maintainAspectRatio: false },
    });
}

function categoryChart(canvas, categories) {
    return new Chart(canvas, {
        type: 'bar',
        data: {
            labels: categories.labels,
            datasets: [{ label: 'Aduan', data: categories.values, backgroundColor: token('primary-500'), hoverBackgroundColor: token('primary-700'), borderRadius: 6, barThickness: 18 }],
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0, color: token('ink-500') }, grid: { color: token('border') }, border: { display: false } },
                y: { grid: { display: false }, ticks: { color: token('ink-700') } },
            },
        },
    });
}

function sparkChart(canvas) {
    const color = token(SPARK_TONES[canvas.dataset.tone] ?? 'primary-600');
    const points = JSON.parse(canvas.dataset.points);

    return new Chart(canvas, {
        type: 'line',
        data: { labels: points.map((_, index) => index), datasets: [{ data: points, borderColor: color, backgroundColor: fade(color, 0.12), fill: true }] },
        options: {
            maintainAspectRatio: false,
            elements: { line: { tension: 0.4, borderWidth: 1.75 }, point: { radius: 0 } },
            scales: { x: { display: false }, y: { display: false, beginAtZero: true } },
            plugins: { tooltip: { enabled: false } },
            events: [],
        },
    });
}

/**
 * Grafik dashboard admin. Data dari <script id="dashboard-data">; tiap grafik dibuat (dan tumbuh) sekali saat terlihat.
 */
export function initDashboardCharts() {
    const source = document.getElementById('dashboard-data');
    const data = source ? JSON.parse(source.textContent) : null;

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = token('ink-700');
    Chart.defaults.animation = REDUCED_MOTION ? false : { duration: 900, easing: 'easeOutQuart' };
    Chart.defaults.plugins.tooltip.backgroundColor = token('ink-900');
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    const builders = {
        trend: (canvas) => data && trendChart(canvas, data.daily),
        status: (canvas) => data && statusChart(canvas, data.status),
        category: (canvas) => data && categoryChart(canvas, data.categories),
        spark: sparkChart,
    };

    const draw = (canvas) => Chart.getChart(canvas) ?? builders[canvas.dataset.chart]?.(canvas);
    const canvases = [...document.querySelectorAll('canvas[data-chart]')];

    if (!('IntersectionObserver' in window)) {
        canvases.forEach(draw);
        return;
    }

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        observer.unobserve(entry.target);
        draw(entry.target);
    }), { threshold: 0.25 });
    canvases.forEach((canvas) => observer.observe(canvas));
}
