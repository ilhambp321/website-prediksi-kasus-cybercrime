import Alpine from 'alpinejs';

window.Alpine = Alpine;

let chartPromise = null;
window.ensureChartJs = () => {
    if (window.Chart) {
        return Promise.resolve(window.Chart);
    }
    if (!chartPromise) {
        chartPromise = import('chart.js/auto').then((mod) => {
            window.Chart = mod.default || mod.Chart;
            if (typeof window.getCyberThemeDark === 'function' && window.Chart) {
                const isDark = window.getCyberThemeDark();
                window.Chart.defaults.color = isDark ? '#cbd5e1' : '#475569';
                window.Chart.defaults.borderColor = isDark
                    ? 'rgba(148, 163, 184, 0.16)'
                    : 'rgba(148, 163, 184, 0.25)';
            }
            return window.Chart;
        });
    }
    return chartPromise;
};

let leafletPromise = null;
window.ensureLeaflet = () => {
    if (window.L) {
        return Promise.resolve(window.L);
    }
    if (!leafletPromise) {
        leafletPromise = Promise.all([
            import('leaflet'),
            import('leaflet/dist/leaflet.css'),
        ]).then(([mod]) => {
            window.L = mod.default || mod;
            return window.L;
        });
    }
    return leafletPromise;
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        if (document.querySelector('canvas')) {
            window.ensureChartJs();
        }
    }, { once: true });
} else if (document.querySelector('canvas')) {
    window.ensureChartJs();
}

Alpine.start();
