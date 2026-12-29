<script>
(function () {
    const applyTheme = (isDark) => {
        document.documentElement.classList.toggle('theme-dark', isDark);
        document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
        if (window.Chart) {
            window.Chart.defaults.color = isDark ? '#cbd5e1' : '#475569';
            window.Chart.defaults.borderColor = isDark ? 'rgba(148, 163, 184, 0.16)' : 'rgba(148, 163, 184, 0.25)';
            const instances = window.Chart.instances ? Object.values(window.Chart.instances) : [];
            instances.forEach((chart) => {
                if (chart && typeof chart.update === 'function') {
                    chart.update('none');
                }
            });
        }
    };

    const saved = localStorage.getItem('cybercrime_theme');
    const initialDark = saved === 'dark';
    applyTheme(initialDark);

    window.getCyberThemeDark = () => document.documentElement.classList.contains('theme-dark');
    window.setCyberThemeDark = (isDark) => {
        localStorage.setItem('cybercrime_theme', isDark ? 'dark' : 'light');
        applyTheme(Boolean(isDark));
        window.dispatchEvent(new CustomEvent('cyber-theme-change', { detail: { dark: Boolean(isDark) } }));
    };

    document.addEventListener('DOMContentLoaded', () => {
        applyTheme(window.getCyberThemeDark());
    });
})();
</script>
