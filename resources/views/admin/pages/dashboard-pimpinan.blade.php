@extends('layouts.admin')
@section('title', 'Dashboard Pimpinan Mode Baca (3.16)')

@section('content')
<div class="space-y-6 min-w-0">
    {{-- Read-only Banner --}}
    <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-indigo-500 text-white text-[10px] font-bold uppercase tracking-wider">Mode Baca Saja (Admin &bull; 3.16)</span>
                <span class="text-xs text-slate-300">Dataset Terverifikasi: <strong class="text-white font-mono">{{ $activeDataset?->versi ?? '-' }}</strong></span>
                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-bold">HANYA HASIL PUBLISHED</span>
                <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-200 text-[10px] font-bold">Data Simulasi</span>
            </div>
            <h1 class="text-lg sm:text-xl font-bold leading-snug">Ringkasan Eksekutif &amp; Prediksi Cybercrime (Tampilan Pimpinan)</h1>
            <p class="text-xs text-slate-400">Mengikuti status publikasi &amp; hak akses Pimpinan: hanya menampilkan hasil <strong>PUBLISHED</strong> tanpa akses ubah interpretasi atau angka hasil model.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold border border-white/20 self-start sm:self-auto shrink-0">
            &larr; Kembali ke Dashboard Admin
        </a>
    </div>

    {{-- 4 KPI Eksekutif --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-xs font-medium text-slate-500">Total Kasus Terverifikasi (2023&ndash;2025)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totalKasus, 0, ',', '.') }}</div>
            <div class="text-[11px] text-emerald-600 font-semibold mt-1">Sumber: Dataset CLEAN {{ $activeDataset?->versi }}</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-xs font-medium text-slate-500">Akumulasi Kerugian Tercatat</div>
            <div class="text-2xl font-extrabold text-rose-600 mt-1">Rp {{ number_format($totalKerugian / 1000000000000, 2, ',', '.') }} Triliun</div>
            <div class="text-[11px] text-slate-400 mt-1 truncate">Rp {{ number_format($totalKerugian, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-xs font-medium text-slate-500">Publikasi Resmi Aktif</div>
            <div class="text-xl font-extrabold text-indigo-600 mt-1 font-mono">{{ $publishedBatch?->batch_id ?? ($publishedPrediction?->kode ?? 'Belum Ada') }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Status: {{ $publishedPrediction?->status ?? 'DRAFT Disembunyikan' }}</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-xs font-medium text-slate-500">Model Aktif &amp; Ambang Peringatan</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $activeModel?->kode ?? 'Belum Aktif' }}</div>
            <div class="text-[11px] text-amber-700 font-semibold mt-1">{{ $activeModel?->versi ?? '-' }} &bull; Ambang Lonjakan: &ge; +{{ $ambangNaik }}%</div>
        </div>
    </div>

    {{-- Ringkasan Evaluasi & Model Lolos Publikasi yang Diterima Pimpinan (Read-Only) --}}
    @if ($publishedBatch)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <span class="font-bold text-slate-900">Evaluasi Gerbang Publikasi ({{ $publishedBatch->batch_id }} &bull; Hanya LR Mingguan Terpublikasi &bull; Data Simulasi)</span>
                <span class="text-slate-500">Hanya Baca &bull; Tanpa Tombol Edit/Publikasi</span>
            </div>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="p-3">Algoritma</th>
                        <th class="p-3">Granularitas</th>
                        <th class="p-3">Model &amp; Versi</th>
                        <th class="p-3">sMAPE TEST vs Baseline Naive</th>
                        <th class="p-3">Status Gerbang Publikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach (($fourPublishedItems ?? $publishedBatch->items) as $it)
                        @php $m = $it->eval_metrics_json ?? []; @endphp
                        <tr>
                            <td class="p-3 font-bold text-slate-900">{{ $it->algorithm }}</td>
                            <td class="p-3">{{ $it->granularity }} @if($it->granularity === 'Monthly')<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Eksperimental</span>@endif</td>
                            <td class="p-3 font-mono text-indigo-700">{{ $it->model_id }} ({{ $it->model_version }})</td>
                            <td class="p-3 font-mono font-bold">
                                {{ isset($m['test_smape']) ? $m['test_smape'] . '%' : 'N/A' }}
                                @if (isset($m['baseline_naive_smape']))
                                    <span class="text-[10px] {{ ($m['beats_baseline'] ?? false) ? 'text-emerald-700' : 'text-rose-700' }}">(Naive: {{ $m['baseline_naive_smape'] }}%)</span>
                                @endif
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $it->boleh_publikasi ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $it->boleh_publikasi ? 'Lolos & Terbit' : 'Diblokir (Tidak Tampil di Pimpinan)' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (!empty($projectionScenarios))
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <h3 class="font-bold text-slate-900">Skenario Proyeksi Tahunan 2026&ndash;2035 (Terpisah dari ML)</h3>
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Bukan Prediksi Teruji &bull; Data Simulasi</span>
            </div>
            <p class="text-slate-600">Ringkasan 3 skenario jangka panjang berbasis total 2023&ndash;2025 (17.159, 19.984, 23.440): <strong>Tren Berlanjut</strong>, <strong>Melambat</strong>, dan <strong>Stagnan</strong>. Tahun 2031&ndash;2035 bersifat <strong>Ilustrasi</strong>.</p>
        </div>
    @endif

    @include('partials.interactive-charts-and-map')

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2.5 min-w-0">
            <h3 class="font-bold text-slate-900">Kategori Korban</h3>
            @foreach ($victimDist as $vd)
                <div class="flex justify-between text-slate-700"><span>{{ $vd->jenis_korban }}</span><span class="font-mono font-bold">{{ number_format($vd->total, 0, ',', '.') }}</span></div>
            @endforeach
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2.5 min-w-0">
            <h3 class="font-bold text-slate-900">Status Penyelesaian Kasus</h3>
            @foreach ($statusDist as $sd)
                <div class="flex justify-between text-slate-700"><span>{{ $sd->status_kasus }}</span><span class="font-mono font-bold">{{ number_format($sd->total, 0, ',', '.') }}</span></div>
            @endforeach
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-2.5 min-w-0">
            <h3 class="font-bold text-slate-900">Sumber Masuknya Laporan</h3>
            @foreach ($sourceDist as $src)
                <div class="flex justify-between text-slate-700"><span>{{ $src->sumber_laporan }}</span><span class="font-mono font-bold">{{ number_format($src->total, 0, ',', '.') }}</span></div>
            @endforeach
        </div>
    </div>
</div>
@endsection
