<script>
function forecastVisualSuite(payload) {
    const palette = [
        '#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#e11d48',
        '#8b5cf6', '#14b8a6', '#f97316', '#6366f1', '#ec4899',
        '#06b6d4', '#84cc16', '#3b82f6', '#a855f7'
    ];

    const scopeMode = payload.scopeMode || 'mingguan';
    const rawPrimary = JSON.parse(JSON.stringify(payload.primaryRows || []));
    const rawMonthly = JSON.parse(JSON.stringify(payload.monthlyRows || []));
    const rawDimData = JSON.parse(JSON.stringify(payload.dimData || {}));
    const rawMapPoints = JSON.parse(JSON.stringify(payload.mapPoints || []));
    const isLoss = Boolean(payload.isLoss);

    let lineChart = null;
    let barChart = null;
    let donutChart = null;

    return {
        anim3dEnabled: false,
        mapLoaded: false,
        barTab: scopeMode === 'tahunan' ? 'tahunan' : 'bulanan',
        donutTab: payload.firstDimKey || 'model_share',
        donutLegend: [],
        donutCenterLabel: 'Total',
        donutCenterValue: '0',
        mapPoints: rawMapPoints,
        regionSearch: '',
        selectedProvinceName: payload.selectedProvince || (rawMapPoints[0] ? rawMapPoints[0].wilayah : 'DKI Jakarta'),

        get filteredRegions() {
            const q = this.regionSearch.trim().toLowerCase();
            if (!q) return this.mapPoints;
            return this.mapPoints.filter(r => r.wilayah.toLowerCase().includes(q));
        },

        get googleMapsEmbedUrl() {
            const q = encodeURIComponent(this.selectedProvinceName + ', Indonesia');
            return `https://maps.google.com/maps?q=${q}&t=&z=7&ie=UTF8&iwloc=&output=embed`;
        },

        get googleMapsExternalUrl() {
            const reg = rawMapPoints.find(r => r.wilayah === this.selectedProvinceName);
            if (reg) {
                return `https://www.google.com/maps/search/?api=1&query=${reg.lat},${reg.lng}`;
            }
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(this.selectedProvinceName + ', Indonesia')}`;
        },

        init() {
            const boot = async () => {
                if (window.ensureChartJs) {
                    await window.ensureChartJs();
                } else if (!window.Chart) {
                    setTimeout(boot, 60);
                    return;
                }
                this.renderLineChart();
                this.renderBarChart();
                this.renderDonutChart();
            };

            this.$nextTick(() => {
                boot();
                this.bind3dTilt();
                this.initMapObserver();
                let resizeTimer = null;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        if (lineChart) lineChart.resize();
                        if (barChart) barChart.resize();
                        if (donutChart) donutChart.resize();
                    }, 100);
                }, { passive: true });
            });
        },

        initMapObserver() {
            const el = this.$refs.gmapStage;
            if (!el || !('IntersectionObserver' in window)) {
                this.mapLoaded = true;
                return;
            }
            const obs = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.mapLoaded = true;
                    obs.disconnect();
                }
            }, { rootMargin: '120px' });
            obs.observe(el);
        },

        bind3dTilt() {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            document.querySelectorAll('[data-tilt-3d]').forEach((stage) => {
                const tiltEl = stage.querySelector('.pw-tilt-3d');
                if (!tiltEl) return;

                let rafId = null;
                let nextTransform = '';
                const applyTilt = (clientX, clientY) => {
                    if (!this.anim3dEnabled) {
                        if (tiltEl.style.transform) {
                            tiltEl.style.transform = '';
                        }
                        return;
                    }
                    const rect = stage.getBoundingClientRect();
                    const nx = ((clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2;
                    const ny = ((clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2;
                    const rotY = Math.max(-4.5, Math.min(4.5, nx * 4.5));
                    const rotX = Math.max(-3.5, Math.min(3.5, -ny * 3.5));
                    nextTransform = `rotateX(${rotX.toFixed(2)}deg) rotateY(${rotY.toFixed(2)}deg)`;
                    if (!rafId) {
                        rafId = requestAnimationFrame(() => {
                            tiltEl.style.transform = nextTransform;
                            rafId = null;
                        });
                    }
                };

                stage.addEventListener('mousemove', (e) => applyTilt(e.clientX, e.clientY), { passive: true });
                stage.addEventListener('mouseleave', () => {
                    tiltEl.style.transform = '';
                });
            });
        },

        setBarTab(tab) {
            this.barTab = tab;
            this.renderBarChart();
        },

        setDonutTab(tab) {
            this.donutTab = tab;
            this.renderDonutChart();
        },

        focusProvince(reg) {
            this.selectedProvinceName = reg.wilayah;
            this.mapLoaded = true;
        },

        renderLineChart() {
            if (!window.Chart || !this.$refs.lineCanvas) return;
            if (lineChart) {
                lineChart.destroy();
                lineChart = null;
            }

            const labels = rawPrimary.map(r => (
                scopeMode === 'tahunan'
                    ? String(r.tahun)
                    : (scopeMode === 'bulanan' ? r.bulan_nama : `${r.bulan_nama.slice(0, 3)} M${r.minggu_ke}`)
            ));

            lineChart = new window.Chart(this.$refs.lineCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: isLoss ? 'Linear Regression (Miliar Rp)' : (scopeMode === 'tahunan' ? 'Linear Regression (Ekstrapolasi Linier)' : 'Linear Regression (Kasus)'),
                            data: rawPrimary.map(r => isLoss ? Number((r.lr_kerugian_rp / 1e9).toFixed(3)) : r.lr_kasus),
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.12)',
                            fill: true,
                            borderWidth: 2.5,
                            pointRadius: rawPrimary.length > 20 ? 2 : 4,
                            tension: 0.28
                        },
                        {
                            label: isLoss ? 'Random Forest (Miliar Rp)' : (scopeMode === 'tahunan' ? 'Random Forest (Cenderung Datar)' : 'Random Forest (Kasus)'),
                            data: rawPrimary.map(r => isLoss ? Number((r.rf_kerugian_rp / 1e9).toFixed(3)) : r.rf_kasus),
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.08)',
                            borderDash: scopeMode === 'tahunan' ? [5, 5] : [],
                            fill: true,
                            borderWidth: 2.5,
                            pointRadius: rawPrimary.length > 20 ? 2 : 4,
                            tension: 0.28
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } } }
                    },
                    scales: {
                        x: { ticks: { maxRotation: 45, font: { size: 10 } }, grid: { display: false } },
                        y: {
                            beginAtZero: false,
                            ticks: {
                                font: { size: 10 },
                                callback: (v) => isLoss ? 'Rp ' + Number(v).toLocaleString('id-ID') + 'M' : Number(v).toLocaleString('id-ID')
                            }
                        }
                    }
                }
            });
        },

        renderBarChart() {
            if (!window.Chart || !this.$refs.barCanvas) return;
            if (barChart) {
                barChart.destroy();
                barChart = null;
            }

            if (this.barTab === 'bulanan' || this.barTab === 'triwulan' || this.barTab === 'tahunan') {
                let labels = [];
                let lrSeries = [];
                let rfSeries = [];

                if (this.barTab === 'tahunan') {
                    labels = rawPrimary.map(r => String(r.tahun));
                    lrSeries = rawPrimary.map(r => isLoss ? Number((r.lr_kerugian_rp / 1e9).toFixed(2)) : r.lr_kasus);
                    rfSeries = rawPrimary.map(r => isLoss ? Number((r.rf_kerugian_rp / 1e9).toFixed(2)) : r.rf_kasus);
                } else if (this.barTab === 'triwulan') {
                    const quarters = [
                        { label: 'Q1 (Jan–Mar)', months: [1, 2, 3] },
                        { label: 'Q2 (Apr–Jun)', months: [4, 5, 6] },
                        { label: 'Q3 (Jul–Sep)', months: [7, 8, 9] },
                        { label: 'Q4 (Okt–Des)', months: [10, 11, 12] }
                    ];
                    quarters.forEach((q) => {
                        const qRows = rawMonthly.filter(r => q.months.includes(Number(r.bulan)));
                        const lrSum = qRows.reduce((acc, r) => acc + (isLoss ? Number(r.lr_kerugian_rp) : Number(r.lr_kasus)), 0);
                        const rfSum = qRows.reduce((acc, r) => acc + (isLoss ? Number(r.rf_kerugian_rp) : Number(r.rf_kasus)), 0);
                        labels.push(q.label);
                        lrSeries.push(isLoss ? Number((lrSum / 1e9).toFixed(2)) : Math.round(lrSum));
                        rfSeries.push(isLoss ? Number((rfSum / 1e9).toFixed(2)) : Math.round(rfSum));
                    });
                } else {
                    labels = rawMonthly.map(r => r.bulan_nama.slice(0, 3));
                    lrSeries = rawMonthly.map(r => isLoss ? Number((r.lr_kerugian_rp / 1e9).toFixed(2)) : r.lr_kasus);
                    rfSeries = rawMonthly.map(r => isLoss ? Number((r.rf_kerugian_rp / 1e9).toFixed(2)) : r.rf_kasus);
                }

                barChart = new window.Chart(this.$refs.barCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: isLoss ? 'LR Kerugian (Miliar Rp)' : 'LR Total Kasus',
                                data: lrSeries,
                                backgroundColor: '#4f46e5',
                                borderRadius: 6
                            },
                            {
                                label: isLoss ? 'RF Kerugian (Miliar Rp)' : 'RF Total Kasus',
                                data: rfSeries,
                                backgroundColor: '#10b981',
                                borderRadius: 6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } } }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    font: { size: 10 },
                                    callback: (v) => isLoss ? 'Rp ' + Number(v).toLocaleString('id-ID') + 'M' : Number(v).toLocaleString('id-ID')
                                }
                            }
                        }
                    }
                });
                return;
            }

            const items = (rawDimData[this.barTab] || []).slice(0, 10);
            barChart = new window.Chart(this.$refs.barCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: items.map(i => i.label),
                    datasets: [{
                        label: isLoss ? 'Kerugian Historis (Miliar Rp)' : 'Jumlah Kasus Historis',
                        data: items.map(i => isLoss ? i.kerugian_miliar : i.kasus),
                        backgroundColor: items.map((_, idx) => palette[idx % palette.length]),
                        borderRadius: 6,
                        barThickness: 18
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                font: { size: 10 },
                                callback: (v) => isLoss ? 'Rp ' + Number(v).toLocaleString('id-ID') + 'M' : Number(v).toLocaleString('id-ID')
                            }
                        },
                        y: { ticks: { font: { size: 11, weight: '600' } }, grid: { display: false } }
                    }
                }
            });
        },

        renderDonutChart() {
            if (!window.Chart || !this.$refs.donutCanvas) return;
            if (donutChart) {
                donutChart.destroy();
                donutChart = null;
            }

            let source = [];
            if (this.donutTab === 'model_share') {
                const lrTotal = rawPrimary.reduce((a, r) => a + (isLoss ? Number(r.lr_kerugian_rp) : Number(r.lr_kasus)), 0);
                const rfTotal = rawPrimary.reduce((a, r) => a + (isLoss ? Number(r.rf_kerugian_rp) : Number(r.rf_kasus)), 0);
                source = [
                    { label: 'Linear Regression', total: isLoss ? Number((lrTotal / 1e9).toFixed(2)) : Math.round(lrTotal) },
                    { label: 'Random Forest', total: isLoss ? Number((rfTotal / 1e9).toFixed(2)) : Math.round(rfTotal) }
                ];
                this.donutCenterLabel = isLoss ? 'Total (M Rp)' : 'Total Prediksi';
            } else {
                const rows = rawDimData[this.donutTab] || [];
                source = rows.slice(0, 8).map(i => ({
                    label: i.label,
                    total: isLoss ? i.kerugian_miliar : i.kasus
                }));
                this.donutCenterLabel = isLoss ? 'Kerugian (M)' : 'Total Kasus';
            }

            const totalSum = source.reduce((a, b) => a + Number(b.total), 0);
            const safeDiv = totalSum > 0 ? totalSum : 1;
            this.donutCenterValue = isLoss
                ? 'Rp ' + Number(totalSum.toFixed(1)).toLocaleString('id-ID') + 'M'
                : Number(Math.round(totalSum)).toLocaleString('id-ID');

            const legendItems = source.map((item, idx) => ({
                label: item.label,
                total: Number(item.total),
                pct: ((Number(item.total) / safeDiv) * 100).toFixed(1),
                color: palette[idx % palette.length]
            }));
            this.donutLegend = legendItems;

            donutChart = new window.Chart(this.$refs.donutCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: legendItems.map(i => i.label),
                    datasets: [{
                        data: legendItems.map(i => i.total),
                        backgroundColor: legendItems.map(i => i.color),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const item = legendItems[ctx.dataIndex];
                                    if (!item) return '';
                                    const valStr = isLoss ? 'Rp ' + item.total.toLocaleString('id-ID') + 'M' : item.total.toLocaleString('id-ID');
                                    return ` ${item.label}: ${valStr} (${item.pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    };
}
</script>
