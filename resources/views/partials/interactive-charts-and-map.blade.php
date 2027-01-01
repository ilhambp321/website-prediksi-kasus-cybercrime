<div class="space-y-6 min-w-0"
     x-data="analyticsVisualSuite({
         trendAll: {{ json_encode($trendAll) }},
         crimeDist: {{ json_encode($crimeDist) }},
         platformDist: {{ json_encode($platformDist) }},
         regionMapData: {{ json_encode($regionMapData) }},
         victimDist: {{ json_encode($victimDist) }},
         statusDist: {{ json_encode($statusDist) }},
         sourceDist: {{ json_encode($sourceDist) }},
         totalKasus: {{ $totalKasus }}
     })"
     x-init="init()">

    {{-- 1. Diagram Line Interaktif (Aktual & Proyeksi Prediksi) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Diagram Garis (Line Chart)</div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900">Tren Historis Aktual &amp; Proyeksi Prediksi 12 Bulan ({{ $forecastYear ?? 2026 }})</h2>
                <p class="text-xs text-slate-500">Garis solid menampilkan data historis terverifikasi; garis putus-putus menampilkan proyeksi 12 bulan model {{ ($activeModel ?? null)?->kode ?? 'RF v2.4' }} berdasarkan hasil Analis.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                    <button type="button" @click="setLineRange('6m')"
                            :class="lineRange === '6m' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">6 Bln</button>
                    <button type="button" @click="setLineRange('12m')"
                            :class="lineRange === '12m' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">12 Bln</button>
                    <button type="button" @click="setLineRange('all')"
                            :class="lineRange === 'all' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">36 Bln (Penuh)</button>
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                    <button type="button" @click="setLineMetric('kasus')"
                            :class="lineMetric === 'kasus' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Jumlah Kasus</button>
                    <button type="button" @click="setLineMetric('kerugian')"
                            :class="lineMetric === 'kerugian' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Kerugian (Miliar Rp)</button>
                </div>
            </div>
        </div>
        <div class="relative w-full h-64 sm:h-72 lg:h-80">
            <canvas x-ref="lineCanvas"></canvas>
        </div>
    </div>

    {{-- 2. Diagram Bar & Diagram Donuts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Diagram Bar (Charts) --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Diagram Batang (Bar Chart)</div>
                    <h2 class="font-bold text-sm sm:text-base text-slate-900">Peringkat Dimensi Kasus &amp; Kerugian</h2>
                </div>
                <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs self-start">
                    <button type="button" @click="setBarTab('kejahatan')"
                            :class="barTab === 'kejahatan' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Jenis Kejahatan</button>
                    <button type="button" @click="setBarTab('platform')"
                            :class="barTab === 'platform' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Platform</button>
                    <button type="button" @click="setBarTab('wilayah')"
                            :class="barTab === 'wilayah' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Top 10 Wilayah</button>
                </div>
            </div>
            <div class="relative w-full h-72 sm:h-80">
                <canvas x-ref="barCanvas"></canvas>
            </div>
        </div>

        {{-- Diagram Donuts --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0 flex flex-col">
            <div class="flex flex-col gap-2">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Diagram Donat (Donut Chart)</div>
                    <h2 class="font-bold text-sm sm:text-base text-slate-900">Proporsi Kategori &amp; Dimensi</h2>
                </div>
                <div class="flex flex-wrap gap-1.5 text-[11px]">
                    <button type="button" @click="setDonutTab('kejahatan')"
                            :class="donutTab === 'kejahatan' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Kejahatan</button>
                    <button type="button" @click="setDonutTab('korban')"
                            :class="donutTab === 'korban' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Korban</button>
                    <button type="button" @click="setDonutTab('status')"
                            :class="donutTab === 'status' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Status Kasus</button>
                    <button type="button" @click="setDonutTab('sumber')"
                            :class="donutTab === 'sumber' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-2.5 py-1 rounded-lg font-semibold transition">Sumber</button>
                </div>
            </div>
            <div class="relative w-full h-56 sm:h-64 flex items-center justify-center">
                <canvas x-ref="donutCanvas"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total</span>
                    <span class="text-lg font-extrabold text-slate-900">{{ number_format($totalKasus, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-1.5 pt-2 border-t border-slate-100 text-[11px] max-h-28 overflow-y-auto">
                <template x-for="item in donutLegend" :key="item.label">
                    <div class="flex items-center justify-between gap-1.5 px-2 py-1 rounded bg-slate-50 min-w-0">
                        <span class="flex items-center gap-1.5 truncate">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + item.color"></span>
                            <span class="truncate text-slate-700 font-medium" x-text="item.label"></span>
                        </span>
                        <span class="font-mono font-bold text-slate-900 shrink-0" x-text="item.pct + '%'"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- 3. Peta Sebaran Geografis Interaktif (Leaflet & Google Maps) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Pemetaan Wilayah Nasional (Geospasial)</div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900">Peta Sebaran Kasus Cybercrime &amp; Integrasi Google Maps</h2>
                <p class="text-xs text-slate-500">Klik penanda provinsi pada peta atau daftar wilayah di samping untuk memantau detail kasus, kerugian, atau membukanya di Google Maps.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                    <button type="button" @click="setMapMode('leaflet')"
                            :class="mapMode === 'leaflet' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg font-semibold transition">Peta Interaktif (Leaflet)</button>
                    <button type="button" @click="setMapMode('gmaps')"
                            :class="mapMode === 'gmaps' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg font-semibold transition">Google Maps Live</button>
                </div>
                <button type="button" x-show="mapMode === 'leaflet'" @click="resetMap()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">
                    Reset Indonesia
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            <div class="lg:col-span-8 min-w-0 relative">
                {{-- Leaflet Interactive Map --}}
                <div x-show="mapMode === 'leaflet'" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                    <div x-ref="leafletContainer" class="w-full h-72 sm:h-96"></div>
                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Tinggi (&ge; 5.000 kasus)</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Sedang (2.500&ndash;4.999)</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-indigo-600 inline-block"></span> Normal (&lt; 2.500)</span>
                        </div>
                        <span>14 Provinsi Terpetakan</span>
                    </div>
                </div>

                {{-- Google Maps Live Embed --}}
                <div x-show="mapMode === 'gmaps'" x-cloak class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex flex-col">
                    <div class="px-3 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-slate-700 shrink-0">Fokus Google Maps:</span>
                            <select x-model="selectedProvinceName" @change="selectProvinceByName(selectedProvinceName)"
                                    class="px-2.5 py-1 border border-slate-300 rounded-lg text-xs font-semibold bg-white">
                                <template x-for="r in regionMapData" :key="r.wilayah">
                                    <option :value="r.wilayah" x-text="r.wilayah + ' (' + r.total.toLocaleString('id-ID') + ' kasus)'"></option>
                                </template>
                            </select>
                        </div>
                        <a :href="googleMapsExternalUrl" target="_blank" rel="noopener noreferrer"
                           class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shrink-0">
                            Buka di Google Maps &nearr;
                        </a>
                    </div>
                    <iframe :src="googleMapsEmbedUrl"
                            class="w-full h-72 sm:h-96 border-0"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                </div>
            </div>

            {{-- Region Interactive Sidebar List --}}
            <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col min-w-0 max-h-[27rem]">
                <div class="p-3 border-b border-slate-200 bg-white rounded-t-xl flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-900">Sebaran 14 Wilayah</span>
                    <input type="text" x-model="regionSearch" placeholder="Cari provinsi..."
                           class="w-36 px-2.5 py-1 border border-slate-300 rounded-lg text-xs">
                </div>
                <div class="divide-y divide-slate-200 overflow-y-auto flex-1">
                    <template x-for="reg in filteredRegions" :key="reg.wilayah">
                        <button type="button" @click="focusProvince(reg)"
                                :class="selectedProvinceName === reg.wilayah ? 'bg-indigo-50 border-l-4 border-l-indigo-600' : 'hover:bg-white'"
                                class="w-full text-left p-3 transition flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="reg.wilayah"></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                                          :class="reg.level === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (reg.level === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700')"
                                          x-text="reg.level"></span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="'Dominan: ' + reg.top_crime"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-mono text-xs font-bold text-indigo-700" x-text="reg.total.toLocaleString('id-ID') + ' kasus'"></div>
                                <div class="text-[10px] text-slate-500" x-text="'Rp ' + reg.kerugian_miliar.toLocaleString('id-ID') + ' M'"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function analyticsVisualSuite(payload) {
    const palette = [
        '#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#e11d48',
        '#8b5cf6', '#14b8a6', '#f97316', '#6366f1', '#ec4899',
        '#06b6d4', '#84cc16'
    ];

    // Non-reactive raw data & library instances (avoids Alpine Proxy breaking Chart.js v4 & Leaflet)
    const rawTrendAll = JSON.parse(JSON.stringify(payload.trendAll || []));
    const rawCrimeDist = JSON.parse(JSON.stringify(payload.crimeDist || []));
    const rawPlatformDist = JSON.parse(JSON.stringify(payload.platformDist || []));
    const rawRegionMapData = JSON.parse(JSON.stringify(payload.regionMapData || []));
    const rawVictimDist = JSON.parse(JSON.stringify(payload.victimDist || []));
    const rawStatusDist = JSON.parse(JSON.stringify(payload.statusDist || []));
    const rawSourceDist = JSON.parse(JSON.stringify(payload.sourceDist || []));

    let lineChart = null;
    let barChart = null;
    let donutChart = null;
    let leafletMap = null;
    const markersByProvince = {};

    return {
        regionMapData: rawRegionMapData,
        lineRange: '12m',
        lineMetric: 'kasus',
        barTab: 'kejahatan',
        donutTab: 'kejahatan',
        donutLegend: [],

        mapMode: 'leaflet',
        regionSearch: '',
        selectedProvinceName: rawRegionMapData[0] ? rawRegionMapData[0].wilayah : 'DKI Jakarta',

        get filteredRegions() {
            const q = this.regionSearch.trim().toLowerCase();
            if (!q) return this.regionMapData;
            return this.regionMapData.filter(r => r.wilayah.toLowerCase().includes(q));
        },

        get googleMapsEmbedUrl() {
            const q = encodeURIComponent(this.selectedProvinceName + ', Indonesia');
            return `https://maps.google.com/maps?q=${q}&t=&z=7&ie=UTF8&iwloc=&output=embed`;
        },

        get googleMapsExternalUrl() {
            const reg = rawRegionMapData.find(r => r.wilayah === this.selectedProvinceName);
            if (reg) {
                return `https://www.google.com/maps/search/?api=1&query=${reg.lat},${reg.lng}`;
            }
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(this.selectedProvinceName + ', Indonesia')}`;
        },

        init() {
            const bootVisuals = async () => {
                if (window.ensureChartJs && window.ensureLeaflet) {
                    await Promise.all([window.ensureChartJs(), window.ensureLeaflet()]);
                } else if (!window.Chart || !window.L) {
                    setTimeout(bootVisuals, 60);
                    return;
                }
                this.renderLineChart();
                this.renderBarChart();
                this.renderDonutChart();
                this.initLeafletMap();
            };

            this.$nextTick(() => {
                bootVisuals();
                window.addEventListener('resize', () => {
                    if (lineChart) lineChart.resize();
                    if (barChart) barChart.resize();
                    if (donutChart) donutChart.resize();
                    if (leafletMap && this.mapMode === 'leaflet') {
                        leafletMap.invalidateSize();
                    }
                });
            });
        },

        setLineRange(range) {
            this.lineRange = range;
            this.renderLineChart();
        },

        setLineMetric(metric) {
            this.lineMetric = metric;
            this.renderLineChart();
        },

        setBarTab(tab) {
            this.barTab = tab;
            this.renderBarChart();
        },

        setDonutTab(tab) {
            this.donutTab = tab;
            this.renderDonutChart();
        },

        setMapMode(mode) {
            this.mapMode = mode;
            if (mode === 'leaflet') {
                this.$nextTick(() => {
                    setTimeout(() => {
                        if (leafletMap) leafletMap.invalidateSize();
                    }, 120);
                });
            }
        },

        renderLineChart() {
            if (!window.Chart || !this.$refs.lineCanvas) return;
            if (lineChart) {
                lineChart.destroy();
                lineChart = null;
            }

            const actualRows = rawTrendAll.filter(r => r.aktual !== null && r.aktual !== undefined);
            const forecastRows = rawTrendAll.filter(r => r.prediksi !== null && r.prediksi !== undefined);
            let selectedActual = actualRows;
            if (this.lineRange === '6m') selectedActual = actualRows.slice(-6);
            if (this.lineRange === '12m') selectedActual = actualRows.slice(-12);
            const rows = [...selectedActual, ...forecastRows];

            const isKasus = this.lineMetric === 'kasus';
            const labels = rows.map(r => r.bulan);
            const actualData = rows.map(r => isKasus ? r.aktual : r.kerugian_miliar);

            const lastActualIdx = rows.reduce((acc, r, idx) => (r.aktual !== null ? idx : acc), -1);
            const predData = rows.map((r, idx) => {
                if (idx === lastActualIdx) {
                    return isKasus ? r.aktual : r.kerugian_miliar;
                }
                return isKasus ? r.prediksi : r.prediksi_kerugian_miliar;
            });

            lineChart = new window.Chart(this.$refs.lineCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: isKasus ? 'Kasus Aktual' : 'Kerugian Aktual (Miliar Rp)',
                            data: actualData,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.12)',
                            fill: true,
                            tension: 0.32,
                            borderWidth: 2.5,
                            pointRadius: this.lineRange === 'all' ? 2 : 4,
                            pointHoverRadius: 6,
                        },
                        {
                            label: isKasus ? 'Prediksi (RF v2.4)' : 'Prediksi Kerugian (Miliar Rp)',
                            data: predData,
                            borderColor: '#f59e0b',
                            backgroundColor: 'rgba(245, 158, 11, 0.10)',
                            borderDash: [6, 5],
                            fill: true,
                            tension: 0.32,
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } }
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const val = ctx.parsed.y;
                                    if (val === null || val === undefined) return null;
                                    return isKasus
                                        ? `${ctx.dataset.label}: ${Number(val).toLocaleString('id-ID')} kasus`
                                        : `${ctx.dataset.label}: Rp ${Number(val).toLocaleString('id-ID')} M`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { maxRotation: 40, font: { size: 10 } }, grid: { display: false } },
                        y: {
                            beginAtZero: false,
                            ticks: {
                                font: { size: 10 },
                                callback: (v) => isKasus ? Number(v).toLocaleString('id-ID') : 'Rp ' + Number(v).toLocaleString('id-ID') + 'M'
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

            let items = [];
            if (this.barTab === 'kejahatan') {
                items = rawCrimeDist.slice(0, 8).map(i => ({ label: i.label, val: i.total, loss: i.kerugian_miliar }));
            } else if (this.barTab === 'platform') {
                items = rawPlatformDist.slice(0, 10).map(i => ({ label: i.label, val: i.total, loss: i.kerugian_miliar }));
            } else {
                items = rawRegionMapData.slice(0, 10).map(i => ({ label: i.wilayah, val: i.total, loss: i.kerugian_miliar }));
            }

            barChart = new window.Chart(this.$refs.barCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: items.map(i => i.label),
                    datasets: [{
                        label: 'Jumlah Kasus',
                        data: items.map(i => i.val),
                        backgroundColor: items.map((_, idx) => palette[idx % palette.length]),
                        borderRadius: 6,
                        barThickness: 18,
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                afterLabel: (ctx) => {
                                    const item = items[ctx.dataIndex];
                                    return item ? `Total Kerugian: Rp ${Number(item.loss).toLocaleString('id-ID')} Miliar` : '';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { font: { size: 10 }, callback: v => Number(v).toLocaleString('id-ID') } },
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
            if (this.donutTab === 'kejahatan') {
                source = rawCrimeDist.map(i => ({ label: i.label, total: Number(i.total) }));
            } else if (this.donutTab === 'korban') {
                source = rawVictimDist.map(i => ({ label: i.jenis_korban, total: Number(i.total) }));
            } else if (this.donutTab === 'status') {
                source = rawStatusDist.map(i => ({ label: i.status_kasus, total: Number(i.total) }));
            } else {
                source = rawSourceDist.map(i => ({ label: i.sumber_laporan, total: Number(i.total) }));
            }

            const totalSum = source.reduce((a, b) => a + b.total, 0) || 1;
            const legendItems = source.map((item, idx) => ({
                label: item.label,
                total: item.total,
                pct: ((item.total / totalSum) * 100).toFixed(1),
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
                                    return item ? ` ${item.label}: ${item.total.toLocaleString('id-ID')} (${item.pct}%)` : '';
                                }
                            }
                        }
                    }
                }
            });
        },

        initLeafletMap() {
            if (!window.L || !this.$refs.leafletContainer || leafletMap) return;

            const isMobile = window.innerWidth < 640;
            leafletMap = window.L.map(this.$refs.leafletContainer, {
                center: [-2.2, 113.5],
                zoom: isMobile ? 4 : 5,
                scrollWheelZoom: true
            });

            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(leafletMap);

            rawRegionMapData.forEach(reg => {
                const color = reg.level === 'Tinggi' ? '#e11d48' : (reg.level === 'Sedang' ? '#f59e0b' : '#4f46e5');
                const radius = Math.max(9, Math.min(26, Math.sqrt(reg.total) / 4.1));
                const gmapLink = `https://www.google.com/maps/search/?api=1&query=${reg.lat},${reg.lng}`;

                const marker = window.L.circleMarker([reg.lat, reg.lng], {
                    radius,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.84
                }).addTo(leafletMap);

                marker.bindPopup(`
                    <div style="min-width:190px;font-size:12px;line-height:1.45;">
                        <div style="font-weight:800;color:#0f172a;font-size:13px;margin-bottom:4px;">${reg.wilayah}</div>
                        <div>Kasus: <strong>${reg.total.toLocaleString('id-ID')}</strong> (${reg.pct}%)</div>
                        <div>Kerugian: <strong>Rp ${reg.kerugian_miliar.toLocaleString('id-ID')} Miliar</strong></div>
                        <div>Dominan: <strong>${reg.top_crime}</strong></div>
                        <div style="margin-top:6px;">
                            <a href="${gmapLink}" target="_blank" rel="noopener noreferrer"
                               style="color:#4f46e5;font-weight:700;text-decoration:underline;">
                               Buka di Google Maps &nearr;
                            </a>
                        </div>
                    </div>
                `);

                marker.on('click', () => {
                    this.selectedProvinceName = reg.wilayah;
                });

                markersByProvince[reg.wilayah] = marker;
            });
        },

        focusProvince(reg) {
            this.selectedProvinceName = reg.wilayah;
            if (this.mapMode === 'leaflet' && leafletMap) {
                leafletMap.flyTo([reg.lat, reg.lng], 7, { duration: 0.6 });
                const m = markersByProvince[reg.wilayah];
                if (m) setTimeout(() => m.openPopup(), 350);
            }
        },

        selectProvinceByName(name) {
            const reg = rawRegionMapData.find(r => r.wilayah === name);
            if (reg) this.focusProvince(reg);
        },

        resetMap() {
            if (leafletMap) {
                const isMobile = window.innerWidth < 640;
                leafletMap.flyTo([-2.2, 113.5], isMobile ? 4 : 5, { duration: 0.5 });
                leafletMap.closePopup();
            }
        }
    };
}
</script>
