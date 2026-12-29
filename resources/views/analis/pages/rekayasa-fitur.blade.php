@extends('layouts.analis')
@section('title', 'Rekayasa Fitur & Katalog (V1–V3)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Rekayasa Fitur + Katalog Fitur + Pratinjau</span>
        <h1 class="text-2xl font-bold text-slate-900">Rekayasa Fitur Terstruktur &amp; Transformasi Target</h1>
        <p class="text-xs text-slate-500">Menghasilkan fitur waktu (<code>Tahun, Bulan, Minggu_Ke, time_index, sin_bulan, cos_bulan</code>) serta One-Hot Encoding dimensi kategori per dataset V1/V2/V3 tanpa fitur pasca-laporan (tanpa <code>Status_Kasus</code> atau <code>Lag_12</code>).</p>
    </div>

    {{-- Katalog 3 Dataset --}}
    <div class="grid lg:grid-cols-3 gap-4 text-xs">
        @foreach ($datasetSpecs as $code => $cSpec)
            <div class="bg-white rounded-2xl border {{ $datasetCode === $code ? 'border-indigo-500 ring-1 ring-indigo-500' : 'border-slate-200' }} p-4 shadow-sm space-y-2">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">{{ $code }}</span>
                    <span class="font-mono text-slate-500">{{ $datasetVersions[$code]?->versi ?? '-' }}</span>
                </div>
                <div class="font-bold text-slate-900">{{ $cSpec['label'] }}</div>
                <div class="text-[11px] text-slate-600">
                    Dimensi One-Hot: <code>{{ implode(', ', $cSpec['dims']) }}</code><br>
                    Target: <code>Total_Kasus</code> &amp; <code>Jumlah_Kerugian_Rp</code>
                </div>
                <a href="{{ route('analis.rekayasa-fitur', ['dataset' => $code]) }}" class="inline-block text-indigo-600 font-semibold hover:underline pt-1">Lihat Pratinjau Fitur {{ $code }} &rarr;</a>
            </div>
        @endforeach
    </div>

    {{-- Konfigurasi Rekayasa Fitur & Target --}}
    <form method="POST" action="{{ route('analis.rekayasa-fitur.save') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
        @csrf
        <h2 class="text-sm font-bold text-slate-900">Konfigurasi Pemrosesan Fitur &amp; Pembagian Data</h2>
        <div class="grid md:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <label class="font-bold text-slate-800 block">Mode Pembagian Data (Split)</label>
                <select name="split_mode" class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white font-semibold">
                    <option value="csv" @selected($splitMode === 'csv')>Split Bawaan CSV 70:30 (Acak per Minggu)</option>
                    <option value="chronological" @selected($splitMode === 'chronological')>Split Kronologis 70:30 di Sistem</option>
                </select>
                <p class="text-[11px] text-slate-500">Bawaan CSV diacak per minggu; mode kronologis menguji rentang waktu akhir secara berurutan.</p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <label class="font-bold text-slate-800 block">Transformasi Target Kerugian</label>
                <label class="flex items-center gap-2 font-semibold text-indigo-800 cursor-pointer">
                    <input type="checkbox" name="use_log1p_loss" value="1" @checked($useLog1pLoss) class="w-4 h-4 accent-indigo-600">
                    <span>Aktifkan <code>log1p</code> + Smearing pada <code>Jumlah_Kerugian_Rp</code></span>
                </label>
                <p class="text-[11px] text-slate-500">Mengatasi distribusi kerugian yang sangat miring (skewed) lalu mengembalikannya dengan <code>expm1</code>.</p>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <label class="font-bold text-slate-800 block">Batas Nilai Prediksi</label>
                <label class="flex items-center gap-2 font-semibold text-emerald-800 cursor-pointer">
                    <input type="checkbox" name="clamp_min_zero" value="1" @checked($clampZero) class="w-4 h-4 accent-emerald-600">
                    <span>Batasi Output Minimal 0 (Non-Negatif)</span>
                </label>
                <p class="text-[11px] text-slate-500">Mencegah prediksi Linear Regression bernilai negatif saat ekstrapolasi kombinasi kategori.</p>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">Simpan Konfigurasi Fitur</button>
        </div>
    </form>

    {{-- Pratinjau Matriks Fitur --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-900 text-sm">Pratinjau Vektor Fitur {{ $datasetCode }} ({{ strtoupper($splitPreview) }})</h2>
                <p class="text-[11px] text-slate-500">Sampel fitur waktu + dimensi kategori + target transformasi <code>log1p</code>.</p>
            </div>
            <div class="flex gap-1.5">
                <a href="{{ route('analis.rekayasa-fitur', ['dataset' => $datasetCode, 'split' => 'train']) }}" class="px-3 py-1 rounded border font-semibold {{ $splitPreview === 'train' ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-300' }}">Train</a>
                <a href="{{ route('analis.rekayasa-fitur', ['dataset' => $datasetCode, 'split' => 'test']) }}" class="px-3 py-1 rounded border font-semibold {{ $splitPreview === 'test' ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-300' }}">Test</a>
            </div>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-800 text-white text-[11px]">
                    <th class="p-2.5">Tahun / Bln / Mgg</th>
                    <th class="p-2.5">time_index</th>
                    <th class="p-2.5">sin / cos Bulan</th>
                    <th class="p-2.5">Kombinasi Dimensi ({{ implode(', ', $spec['dims']) }})</th>
                    <th class="p-2.5 text-right">Total_Kasus</th>
                    <th class="p-2.5 text-right">Jumlah_Kerugian_Rp</th>
                    <th class="p-2.5 text-right">log1p(Kerugian)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($sampleRows as $r)
                    <tr>
                        <td class="p-2.5 font-mono">{{ $r->tahun }} / {{ $r->bulan }} / M{{ $r->minggu_ke }}</td>
                        <td class="p-2.5 font-mono">{{ $r->time_index }}</td>
                        <td class="p-2.5 font-mono text-[11px]">{{ $r->sin_bulan }} / {{ $r->cos_bulan }}</td>
                        <td class="p-2.5 text-slate-700">
                            {{ collect([$r->wilayah, $r->platform, $r->jenis_kejahatan, $r->jenis_kelamin_korban])->filter()->implode(' • ') }}
                        </td>
                        <td class="p-2.5 text-right font-mono font-bold">{{ $r->total_kasus }}</td>
                        <td class="p-2.5 text-right font-mono">Rp {{ number_format($r->jumlah_kerugian_rp, 0, ',', '.') }}</td>
                        <td class="p-2.5 text-right font-mono text-indigo-700">{{ $r->log1p_kerugian }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
