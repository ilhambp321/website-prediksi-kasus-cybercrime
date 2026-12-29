@extends('layouts.analis')
@section('title', 'Pratinjau & Profiling Awal (FT-N-03)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-03</span>
            <h1 class="text-2xl font-bold text-slate-900">Pratinjau, Profiling &amp; Unduh Data Bersih ({{ $activeDataset?->versi ?? '-' }})</h1>
            <p class="text-xs text-slate-500">Profiling bersifat baca saja atas <code>data_kasus_bersih.csv</code> (15 kolom, {{ number_format($totalRows, 0, ',', '.') }} baris). Anda dapat mengunduh berkas CSV bersih resmi dari sini.</p>
        </div>
        <a href="{{ route('analis.profiling-data.export') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
            Unduh Data Bersih (CSV 15 Kolom)
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between"><strong class="text-slate-900">Kesiapan Mingguan</strong><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">LAYAK</span></div>
            <div class="text-lg font-extrabold text-indigo-700 mt-1">{{ $granularityCounts['mingguan'] ?? 0 }} Minggu Utuh</div>
            <div class="text-[11px] text-slate-500">Memenuhi split kronologis 70:30 &amp; Lag 1..4 / Rolling 4.</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between"><strong class="text-slate-900">Kesiapan Bulanan</strong><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">EKSPERIMENTAL</span></div>
            <div class="text-lg font-extrabold text-emerald-700 mt-1">{{ $granularityCounts['bulanan'] ?? 0 }} Bulan</div>
            <div class="text-[11px] text-slate-500">Lag 1..3 &amp; Rolling 3 (33 supervised: 23 TRAIN / 10 TEST).</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between"><strong class="text-slate-900">Skenario Tahunan</strong><span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 font-bold text-[10px]">PROYEKSI</span></div>
            <div class="text-lg font-extrabold text-amber-700 mt-1">{{ $granularityCounts['tahunan'] ?? 0 }} Tahun Historis</div>
            <div class="text-[11px] text-slate-500">Disajikan sebagai 3 Skenario Proyeksi 2026&ndash;2035 (bukan ML).</div>
        </div>
    </div>

    {{-- Statistik Kolom --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-sm text-slate-900">Profil Statistik &amp; Sebaran Kolom (Data MySQL Nyata)</h3>
            <form method="GET" action="{{ route('analis.profiling-data') }}">
                <select name="kolom" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    @foreach ($allowedCols as $key => $label)
                        <option value="{{ $key }}" @selected($kolom === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-slate-400 block">Total Baris Bersih</span>
                <strong class="text-base">{{ number_format($totalRows, 0, ',', '.') }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-slate-400 block">Nilai Unik ({{ $allowedCols[$kolom] }})</span>
                <strong class="text-base">{{ $uniqueCount }} Kategori</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-slate-400 block">Terbanyak #1</span>
                <strong>{{ $topValues->first()['label'] ?? '-' }} ({{ $topValues->first()['pct'] ?? 0 }}%)</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <span class="text-slate-400 block">Ada_Nilai_Diisi / Outlier_Kerugian</span>
                <strong class="text-base text-indigo-700">{{ number_format($imputedCount, 0, ',', '.') }} / {{ number_format($outlierCount ?? 80, 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="space-y-2">
            <div class="font-semibold text-slate-600">Sebaran Nilai Terbanyak ({{ $allowedCols[$kolom] }}):</div>
            @foreach ($topValues as $tv)
                <div class="flex items-center gap-3">
                    <span class="w-44 truncate text-slate-700 font-medium">{{ $tv['label'] }}</span>
                    <div class="flex-1 h-3 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, $tv['pct'] * 1.5) }}%"></div>
                    </div>
                    <span class="w-28 text-right font-mono font-bold">{{ number_format($tv['cnt'], 0, ',', '.') }} ({{ $tv['pct'] }}%)</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tabel Pratinjau --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden text-xs">
        <form method="GET" action="{{ route('analis.profiling-data') }}" class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <input type="hidden" name="kolom" value="{{ $kolom }}">
            <div class="flex gap-2 flex-1 min-w-[240px]">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari berdasarkan ID_Laporan (mis. CC-2025)..."
                       class="flex-1 px-3 py-2 border border-slate-300 rounded-xl font-mono">
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Cari</button>
            </div>
            <span class="text-slate-500 font-semibold">Halaman {{ $rows->currentPage() }} dari {{ $rows->lastPage() }}</span>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse font-mono text-[11px]">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="p-2.5">ID_Laporan</th>
                        <th class="p-2.5">Tanggal_Lapor</th>
                        <th class="p-2.5">Jenis_Kejahatan</th>
                        <th class="p-2.5">Platform</th>
                        <th class="p-2.5">Wilayah</th>
                        <th class="p-2.5">Jenis_Korban</th>
                        <th class="p-2.5">Kerugian_Rp</th>
                        <th class="p-2.5">Status_Kasus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $r)
                        @php $hasImputed = $r->is_imputed_tgl_lapor || $r->is_imputed_jenis_kejahatan || $r->is_imputed_kerugian; @endphp
                        <tr class="{{ $hasImputed ? 'bg-amber-50/70' : '' }}">
                            <td class="p-2.5 font-bold">{{ $r->id_laporan }}</td>
                            <td class="p-2.5 {{ $r->is_imputed_tgl_lapor ? 'bg-amber-100 text-amber-900 font-bold' : '' }}">{{ $r->tanggal_lapor?->format('Y-m-d') }}</td>
                            <td class="p-2.5 {{ $r->is_imputed_jenis_kejahatan ? 'bg-amber-100 text-amber-900 font-bold' : '' }}">{{ $r->jenis_kejahatan }}</td>
                            <td class="p-2.5">{{ $r->platform }}</td>
                            <td class="p-2.5">{{ $r->wilayah }}</td>
                            <td class="p-2.5">{{ $r->jenis_korban }}</td>
                            <td class="p-2.5 {{ $r->is_imputed_kerugian ? 'bg-amber-100 text-amber-900 font-bold' : '' }}">Rp {{ number_format($r->kerugian_rp, 0, ',', '.') }}</td>
                            <td class="p-2.5">{{ $r->status_kasus }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-200">
            {{ $rows->links() }}
        </div>
    </div>
</div>
@endsection
