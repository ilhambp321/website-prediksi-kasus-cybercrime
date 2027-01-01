@php
    $mode = $scopeMode ?? 'mingguan';
    $datasetLabelShort = $datasetSelection ?? $datasetCode;
    $splitScope = $splitType ?? 'all';
    $isBulanan = $mode === 'bulanan';
    $isTahunan = $mode === 'tahunan';
    $horizonLabel = $endYear ?? 2035;
    $periodCountLabel = $isTahunan
        ? ("2026–{$horizonLabel} (" . $rows->count() . ' Thn)')
        : ($isBulanan ? ($rows->count() . ' Bulan') : ($rows->count() . ' Minggu'));
    $lineSubtitle = $isTahunan
        ? "Diagram Charts (Garis Skenario Proyeksi 2026–{$horizonLabel})"
        : ($isBulanan ? 'Diagram Charts (Garis Proyeksi Bulanan Jan–Des)' : 'Diagram Charts (Garis Proyeksi Mingguan M1–M4)');
    $lineHeading = $isTahunan
        ? "Tren Skenario Proyeksi 2026–{$horizonLabel}: {$target} (LR vs RF)"
        : ($isBulanan ? "Tren Bulanan Jan–Des {$tahun}: {$target} (LR vs RF)" : "Tren Mingguan M1–M4: {$target} (LR vs RF)");
    $barHeading = $isTahunan
        ? "Perbandingan Tahunan 2026–{$horizonLabel} & Peringkat Dimensi ({$datasetCode})"
        : "Perbandingan Bulanan & Peringkat Dimensi ({$datasetCode})";
    $modelShareLabel = $isTahunan ? "LR vs RF (2026–{$horizonLabel})" : "LR vs RF ({$tahun})";
@endphp

{{-- 4 Kartu KPI 3D Ringkasan --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
    <div class="pw-stage-3d" data-tilt-3d>
        <div class="pw-tilt-3d">
            <div class="pw-card-3d bg-white p-4 rounded-2xl border border-indigo-200/80 shadow-md">
                <div class="pw-depth-front">
                    <div class="text-slate-500 font-semibold">Total Kasus LR ({{ $periodCountLabel }})</div>
                    <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ number_format($sumLrKasus, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Linear Regression &bull; {{ $datasetLabelShort }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="pw-stage-3d" data-tilt-3d>
        <div class="pw-tilt-3d">
            <div class="pw-card-3d pw-delay-1 bg-white p-4 rounded-2xl border border-emerald-200/80 shadow-md">
                <div class="pw-depth-front">
                    <div class="text-slate-500 font-semibold">Total Kasus RF ({{ $periodCountLabel }})</div>
                    <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($sumRfKasus, 0, ',', '.') }}</div>
                    <div class="text-[11px] text-slate-400 mt-1">Random Forest &bull; {{ $datasetLabelShort }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="pw-stage-3d" data-tilt-3d>
        <div class="pw-tilt-3d">
            <div class="pw-card-3d pw-delay-2 bg-white p-4 rounded-2xl border border-slate-200 shadow-md">
                <div class="pw-depth-front">
                    <div class="text-slate-500 font-semibold">Proyeksi Kerugian LR</div>
                    <div class="text-xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($sumLrLoss / 1e9, 2, ',', '.') }} M</div>
                    <div class="text-[11px] text-slate-400 mt-1">Rp {{ number_format($sumLrLoss, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="pw-stage-3d" data-tilt-3d>
        <div class="pw-tilt-3d">
            <div class="pw-card-3d pw-delay-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-md">
                <div class="pw-depth-front">
                    <div class="text-slate-500 font-semibold">Proyeksi Kerugian RF</div>
                    <div class="text-xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($sumRfLoss / 1e9, 2, ',', '.') }} M</div>
                    <div class="text-[11px] text-slate-400 mt-1">Rp {{ number_format($sumRfLoss, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- 1. Diagram Charts (Line Chart Proyeksi) dengan Efek 3D --}}
<div class="pw-stage-3d" data-tilt-3d>
    <div class="pw-tilt-3d">
        <div class="pw-card-3d bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-lg space-y-3 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2 pw-depth-front">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $lineSubtitle }}</div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ $lineHeading }}</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Proyeksi / Skenario 3D</span>
            </div>
            <div class="relative w-full h-64 sm:h-72 lg:h-80">
                <canvas x-ref="lineCanvas"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- 2. Diagram Batang (Bar Chart) & Diagram Donuts (Donut Chart) dengan Efek 3D --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
    {{-- Diagram Batang --}}
    <div class="lg:col-span-7 pw-stage-3d min-w-0" data-tilt-3d>
        <div class="pw-tilt-3d h-full">
            <div class="pw-card-3d pw-delay-1 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-lg space-y-4 h-full flex flex-col min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pw-depth-front">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Diagram Batang (Bar Chart)</div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ $barHeading }}</h2>
                    </div>
                    <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs self-start">
                        @if ($isTahunan)
                            <button type="button" @click="setBarTab('tahunan')"
                                    :class="barTab === 'tahunan' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition">Tahunan (2026–{{ $horizonLabel }})</button>
                        @else
                            <button type="button" @click="setBarTab('bulanan')"
                                    :class="barTab === 'bulanan' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition">Bulanan ({{ $tahun }})</button>
                        @endif
                        @if ($isBulanan)
                            <button type="button" @click="setBarTab('triwulan')"
                                    :class="barTab === 'triwulan' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition">Triwulan (Q1–Q4)</button>
                        @endif
                        @foreach ($dimData as $dKey => $dRows)
                            <button type="button" @click="setBarTab('{{ $dKey }}')"
                                    :class="barTab === '{{ $dKey }}' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition">{{ $dimLabels[$dKey] ?? $dKey }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="relative w-full h-72 sm:h-80 flex-1">
                    <canvas x-ref="barCanvas"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Diagram Donuts --}}
    <div class="lg:col-span-5 pw-stage-3d min-w-0" data-tilt-3d>
        <div class="pw-tilt-3d h-full">
            <div class="pw-card-3d pw-delay-2 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-lg space-y-4 h-full flex flex-col min-w-0">
                <div class="flex flex-col gap-2 pw-depth-front">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Diagram Donuts (Donut Chart)</div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Proporsi Dimensi &amp; Perbandingan Model</h2>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[11px]">
                        @foreach ($dimData as $dKey => $dRows)
                            <button type="button" @click="setDonutTab('{{ $dKey }}')"
                                    :class="donutTab === '{{ $dKey }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="px-2.5 py-1 rounded-lg font-semibold transition">{{ $dimLabels[$dKey] ?? $dKey }}</button>
                        @endforeach
                        <button type="button" @click="setDonutTab('model_share')"
                                :class="donutTab === 'model_share' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-2.5 py-1 rounded-lg font-semibold transition">{{ $modelShareLabel }}</button>
                    </div>
                </div>
                <div class="relative w-full h-56 sm:h-60 flex items-center justify-center">
                    <canvas x-ref="donutCanvas"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400" x-text="donutCenterLabel"></span>
                        <span class="text-base sm:text-lg font-extrabold text-slate-900" x-text="donutCenterValue"></span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-2 border-t border-slate-100 text-[11px] max-h-32 overflow-y-auto">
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
    </div>
</div>

{{-- 3. Peta Google Maps Interaktif & Sebaran Wilayah (Responsive Desktop & Mobile + 3D) --}}
<div class="pw-stage-3d" data-tilt-3d>
    <div class="pw-tilt-3d">
        <div class="pw-card-3d pw-delay-3 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-lg space-y-4 min-w-0">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pw-depth-front">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Pemetaan Geospasial &bull; Google Maps Live</div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">
                        Peta Google Maps Sebaran Cybercrime
                        @if ($mapDatasetCode !== $datasetCode)
                            <span class="text-xs font-normal text-slate-500">(Referensi Wilayah {{ $mapDatasetCode }} — {{ $splitScope === 'all' ? '100%' : ($splitScope === 'train' ? 'Train 70%' : 'Test 30%') }})</span>
                        @endif
                    </h2>
                    <p class="text-xs text-slate-500">Pilih provinsi dari dropdown atau daftar wilayah di samping untuk memfokuskan peta Google Maps secara langsung.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <select x-model="selectedProvinceName" @change="mapLoaded = true"
                            class="px-3 py-1.5 border border-slate-300 rounded-xl font-semibold bg-white text-slate-800 max-w-full">
                        <template x-for="r in mapPoints" :key="r.wilayah">
                            <option :value="r.wilayah" x-text="r.wilayah + ' (' + r.total.toLocaleString('id-ID') + ' kasus)'"></option>
                        </template>
                    </select>
                    <a :href="googleMapsExternalUrl" target="_blank" rel="noopener noreferrer"
                       class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shrink-0 shadow-sm">
                        Buka di Google Maps &nearr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch" x-ref="gmapStage">
                {{-- Frame Google Maps (Lazy-loaded saat terlihat atau diklik) --}}
                <div class="lg:col-span-8 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex flex-col min-w-0 relative">
                    <template x-if="!mapLoaded">
                        <div class="w-full h-72 sm:h-80 lg:h-[24rem] flex flex-col items-center justify-center gap-3 p-6 text-center bg-slate-50">
                            <div class="text-xs font-semibold text-slate-700">Peta Google Maps siap dimuat untuk <span class="text-indigo-700 font-bold" x-text="selectedProvinceName"></span></div>
                            <button type="button" @click="mapLoaded = true"
                                    class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                                Muat Peta Google Maps Sekarang
                            </button>
                        </div>
                    </template>
                    <template x-if="mapLoaded">
                        <iframe :src="googleMapsEmbedUrl"
                                title="Peta Google Maps Sebaran Kasus Cybercrime"
                                class="w-full h-72 sm:h-80 lg:h-[24rem] border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen></iframe>
                    </template>
                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                        <span>Fokus Aktif: <strong class="text-indigo-700" x-text="selectedProvinceName + ', Indonesia'"></strong></span>
                        <span>14 Provinsi Terpetakan</span>
                    </div>
                </div>

                {{-- Daftar Sebaran Wilayah Interaktif --}}
                <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col min-w-0 max-h-80 lg:max-h-[26.5rem]">
                    <div class="p-3 border-b border-slate-200 bg-white rounded-t-xl flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-slate-900">Sebaran Wilayah</span>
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
                                    <div class="text-[11px] text-slate-500 mt-0.5" x-text="'Kontribusi: ' + reg.pct + '%'"></div>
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
</div>
