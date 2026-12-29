@extends('layouts.pimpinan')
@section('title', 'Prediksi Kasus Terpublikasi (FT-P-02)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Hasil Terpublikasi &bull; FT-P-02</span>
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 text-[10px] font-bold">Data Simulasi &bull; Hanya LR Mingguan Lolos Uji</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Rincian Prediksi LR Mingguan Terpublikasi &amp; Skenario Proyeksi 2026&ndash;2035</h1>
            <p class="text-xs text-slate-500">Hanya membaca hasil berstatus <strong>DIPUBLIKASI</strong> yang lolos gerbang Baseline Naive dan sMAPE TEST &le; 20% (Linear Regression Mingguan). RF Mingguan &amp; model Bulanan diblokir. Skenario 2026&ndash;2035 ditampilkan terpisah.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('pimpinan.prediksi.export') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold">Unduh Tabel CSV (Horizon Resmi)</a>
            <a href="{{ route('pimpinan.catatan', ['konteks' => 'Halaman Prediksi Kasus (FT-P-02)']) }}" class="px-4 py-2 rounded-xl bg-blue-700 text-white font-bold">Beri Arahan Prediksi</a>
        </div>
    </div>

    <form method="GET" action="{{ route('pimpinan.prediksi') }}" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div>
            <label class="block font-bold text-slate-700 mb-1">Versi Terpublikasi</label>
            <select name="kode" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-bold">
                @foreach ($publishedList as $pub)
                    <option value="{{ $pub->kode }}" @selected($selected?->kode === $pub->kode)>{{ $pub->kode }} ({{ $pub->versi }}) &mdash; {{ $pub->horizon }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Dimensi Prediksi</label>
            <select name="dimensi" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-bold">
                <option value="Total Nasional" @selected($dimensi === 'Total Nasional')>Total Nasional</option>
                <option value="Jenis Kejahatan: Penipuan Online" @selected($dimensi === 'Jenis Kejahatan: Penipuan Online')>Jenis Kejahatan: Penipuan Online</option>
                <option value="Wilayah: DKI Jakarta" @selected($dimensi === 'Wilayah: DKI Jakarta')>Wilayah: DKI Jakarta</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Tampilan Model Lolos Gerbang</label>
            <select name="model_view" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-bold">
                @if ($allowLr && $allowRf)
                    <option value="Keduanya" @selected($modelView === 'Keduanya')>Keduanya (LR &amp; RF)</option>
                @endif
                @if ($allowLr)
                    <option value="LR" @selected($modelView === 'LR')>Linear Regression (LR Mingguan)</option>
                @endif
                @if ($allowRf)
                    <option value="RF" @selected($modelView === 'RF')>Random Forest Regressor</option>
                @endif
            </select>
        </div>
    </form>

    {{-- Konteks Metodologi & Metrik TEST (Pengingat Section D) --}}
    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1.5">
        <div class="font-bold flex flex-wrap items-center justify-between gap-2">
            <span>Panduan Membaca Prediksi Masa Depan (Forecast) vs Data Testing (Menguji):</span>
            <span class="font-mono text-[11px] bg-white px-2 py-0.5 rounded border border-amber-300">
                Konteks Uji TEST ({{ $activeSplit?->split_id ?? 'SPL-2026-02' }}): sMAPE LR {{ $lrExperiment?->test_smape ?? '7.91' }}% (Lolos Baseline Naive)
            </span>
        </div>
        <ul class="list-disc pl-5 space-y-1 text-amber-900">
            <li><strong>Pemisahan Tegas TEST vs Forecast:</strong> Periode historis Data Testing (menguji) berakhir di <strong>{{ $lastActualFormatted ?? '-' }}</strong>; angka setelah tanggal aktual terakhir di halaman ini adalah <strong>Prediksi Masa Depan (forecast)</strong>, bukan uji TEST historis.</li>
            <li><strong>Interval Ketidakpastian 95%:</strong> Rentang batas bawah dan atas menunjukkan area kehati-hatian statistik, bukan kepastian mutlak.</li>
            <li><strong>Prediksi Rekursif:</strong> Nilai prediksi bulan awal dipakai untuk bulan berikutnya; horizon jauh memiliki potensi akumulasi galat lebih besar.</li>
            <li><strong>Ringkasan Keterbatasan Publikasi:</strong> {{ $selected?->keterbatasan ?? '-' }}</li>
        </ul>
    </div>

    {{-- Chart.js Proyeksi: Aktual Historis vs TEST vs Forecast Masa Depan --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3"
         x-data="pimpinanPredChart({{ json_encode($combinedTimeline) }})"
         x-init="init()">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-900">
                    Grafik Terpisah: Aktual Historis, Hasil Uji TEST &amp; Prediksi Masa Depan
                    ({{ $rows->count() }} {{ $isWeeklyScope ? 'Minggu LR Mingguan' : 'Bulan' }} Terpublikasi) &mdash; {{ $dimensi }}
                </h3>
                <p class="text-slate-500">Garis hitam = Aktual historis, garis hijau = Forecast LR Mingguan Terpublikasi. Model yang kalah dari Baseline Naive diblokir.</p>
            </div>
            <span class="px-2.5 py-1 rounded bg-slate-100 font-mono text-[11px] text-slate-700">Satuan: Kasus / {{ $isWeeklyScope ? 'Minggu' : 'Bulan' }}</span>
        </div>
        <div class="relative w-full h-72">
            <canvas x-ref="predCanvas"></canvas>
        </div>
    </div>

    <script>
    function pimpinanPredChart(raw) {
        const rows = JSON.parse(JSON.stringify(raw || []));
        let chart = null;
        return {
            init() {
                const boot = () => {
                    if (!window.Chart) { setTimeout(boot, 60); return; }
                    if (chart) chart.destroy();
                    chart = new window.Chart(this.$refs.predCanvas.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: rows.map(r => r.label),
                            datasets: [
                                { label: 'Aktual Historis (TRAIN & TEST)', data: rows.map(r => r.aktual), borderColor: '#0f172a', borderWidth: 2.5, tension: 0.25 },
                                @if ($allowRf){ label: 'Hasil Uji Data Testing RF (TEST)', data: rows.map(r => r.test_rf), borderColor: '#d97706', borderWidth: 2, pointRadius: 4, tension: 0.25 },@endif
                                @if ($allowRf){ label: 'Forecast Masa Depan (Random Forest)', data: rows.map(r => r.forecast_rf), borderColor: '#1d4ed8', borderDash: [6,3], borderWidth: 2.5, tension: 0.25 },@endif
                                @if ($allowLr){ label: 'Forecast Masa Depan (Linear Reg.)', data: rows.map(r => r.forecast_lr), borderColor: '#059669', borderDash: [3,3], borderWidth: 2.5, tension: 0.25 },@endif
                                { label: 'Batas Atas 95% (Forecast)', data: rows.map(r => r.atas), borderColor: '#cbd5e1', borderDash: [2,2], tension: 0.25 },
                                { label: 'Batas Bawah 95% (Forecast)', data: rows.map(r => r.bawah), borderColor: '#cbd5e1', borderDash: [2,2], tension: 0.25 }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: { legend: { position: 'bottom' } },
                            scales: { y: { title: { display: true, text: 'Jumlah Kasus (Laporan)' } } }
                        }
                    });
                };
                this.$nextTick(boot);
            }
        };
    }
    </script>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px]">
                    <th class="p-3.5">Periode Prediksi</th>
                    @if ($allowLr && $modelView !== 'RF')<th class="p-3.5">Prediksi Linear Regression</th>@endif
                    @if ($allowRf && $modelView !== 'LR')<th class="p-3.5">Prediksi Random Forest</th>@endif
                    <th class="p-3.5">Batas Bawah 95%</th>
                    <th class="p-3.5">Batas Atas 95%</th>
                    @if ($allowLr && $allowRf && $modelView === 'Keduanya')<th class="p-3.5">Selisih Model</th>@endif
                    <th class="p-3.5">Status Nilai</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $row['periode'] }}</td>
                        @if ($allowLr && $modelView !== 'RF')<td class="p-3.5 font-mono font-bold text-blue-700">{{ number_format($row['lr'] ?? 0, 0, ',', '.') }} kasus</td>@endif
                        @if ($allowRf && $modelView !== 'LR')<td class="p-3.5 font-mono font-bold text-blue-700">{{ number_format($row['rf'] ?? 0, 0, ',', '.') }} kasus</td>@endif
                        <td class="p-3.5 font-mono text-slate-600">{{ number_format($row['bawah'] ?? 0, 0, ',', '.') }}</td>
                        <td class="p-3.5 font-mono text-slate-600">{{ number_format($row['atas'] ?? 0, 0, ',', '.') }}</td>
                        @if ($allowLr && $allowRf && $modelView === 'Keduanya')<td class="p-3.5 font-mono">{{ number_format($row['selisih'] ?? 0, 0, ',', '.') }} kasus</td>@endif
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded font-semibold {{ !empty($row['dipotong_nol']) ? 'bg-rose-100 text-rose-800' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ !empty($row['dipotong_nol']) ? 'Dipotong ke 0' : 'Valid (>= 0)' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-400">Belum ada hasil prediksi terpublikasi untuk versi atau dimensi terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($rows->isNotEmpty())
                <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-mono font-bold text-slate-900">
                    <tr>
                        <td class="p-3.5 font-sans">Total ({{ $rows->count() }} Periode {{ $isWeeklyScope ? 'Mingguan' : 'Bulanan' }})</td>
                        @if ($allowLr && $modelView !== 'RF')<td class="p-3.5 text-blue-700">{{ number_format($rows->sum('lr'), 0, ',', '.') }} kasus</td>@endif
                        @if ($allowRf && $modelView !== 'LR')<td class="p-3.5 text-blue-700">{{ number_format($rows->sum('rf'), 0, ',', '.') }} kasus</td>@endif
                        <td class="p-3.5 text-slate-500">{{ number_format($rows->sum('bawah'), 0, ',', '.') }}</td>
                        <td class="p-3.5 text-slate-500">{{ number_format($rows->sum('atas'), 0, ',', '.') }}</td>
                        @if ($allowLr && $allowRf && $modelView === 'Keduanya')<td class="p-3.5">{{ number_format(abs($rows->sum('lr') - $rows->sum('rf')), 0, ',', '.') }} kasus</td>@endif
                        <td class="p-3.5 font-sans text-emerald-700">Lolos Gerbang Kelayakan</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- Ringkasan 3 Skenario Proyeksi Tahunan 2026 s.d. 2035 (Menggantikan Perbandingan LR vs RF Tahunan) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-900">3 Skenario Proyeksi Tahunan Analis (2026&ndash;2035) &mdash; Bukan Prediksi Teruji</h3>
                <p class="text-slate-500">Tahun 2031&ndash;2035 bersifat <strong>Ilustrasi</strong>. Tidak menggunakan uji LR/RF tahunan.</p>
            </div>
            <a href="{{ route('pimpinan.prediksi-tahunan') }}" class="text-blue-700 font-bold hover:underline">Lihat Grafik Skenario &rarr;</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 lg:grid-cols-10 gap-2">
            @foreach ($yearlyComparison as $yc)
                <div class="p-3 rounded-xl border bg-slate-50 border-slate-200 text-slate-800">
                    <div class="font-mono font-extrabold text-sm">{{ $yc['tahun'] }}</div>
                    <div class="mt-1 font-mono text-[10px] text-rose-700">Tren: <strong>{{ number_format($yc['tren_berlanjut'] ?? 0, 0, ',', '.') }}</strong></div>
                    <div class="font-mono text-[10px] text-blue-700">Lambat: {{ number_format($yc['melambat'] ?? 0, 0, ',', '.') }}</div>
                    <div class="font-mono text-[10px] text-emerald-700">Stagnan: {{ number_format($yc['stagnan'] ?? 0, 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
