@extends('layouts.admin')
@section('title', 'Profiling Data Mentah (F-ADM-04)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Dataset &bull; F-ADM-04</span>
            <h1 class="text-2xl font-bold text-slate-900">Profiling Data Mentah (RAW)</h1>
            <p class="text-xs text-slate-500">Analisis statistik riil, anomali tipe data campuran, duplikat ID, dan outlier pada versi aktif {{ $activeDataset?->versi ?? 'Belum Ada' }} ({{ number_format($activeDataset?->baris_raw ?? 0, 0, ',', '.') }} baris).</p>
        </div>
        <form method="GET" action="{{ route('admin.profiling') }}" class="flex items-center gap-2">
            <select name="kolom" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl text-xs font-bold bg-white">
                @foreach ($columns as $c)
                    <option value="{{ $c }}" @selected($selectedCol === $c)>Kolom: {{ $c }}</option>
                @endforeach
            </select>
            <input type="hidden" name="compare" value="{{ $compare ? '0' : '1' }}">
            <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold border {{ $compare ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300' }}">
                {{ $compare ? 'Tutup Perbandingan Versi' : 'Bandingkan dengan v2.1' }}
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <div class="text-slate-500">Duplikat ID Penuh (Identik 100%)</div>
            <div class="text-xl font-extrabold text-amber-600 mt-1">{{ number_format($fullDupes, 0, ',', '.') }} Baris</div>
            <div class="text-slate-400 mt-0.5">Otomatis disimpan 1 salinan saat pembersihan</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <div class="text-slate-500">ID Sama dengan Isi Berbeda (Konflik)</div>
            <div class="text-xl font-extrabold text-rose-600 mt-1">{{ number_format($conflictsCount, 0, ',', '.') }} Baris</div>
            <div class="text-slate-400 mt-0.5">Masuk antrean review manual (F-ADM-09)</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <div class="text-slate-500">Outlier Kerugian_Rp (&ge; Rp1 Miliar / Negatif)</div>
            <div class="text-xl font-extrabold text-indigo-600 mt-1">{{ number_format($negLossCount + $extremeLossCount, 0, ',', '.') }} Baris</div>
            <div class="text-slate-400 mt-0.5">{{ $negLossCount }} negatif (karantina) &bull; {{ $extremeLossCount }} ekstrem (&ge; Rp1 M)</div>
        </div>
    </div>

    {{-- Frekuensi Observasi Per Bulan & Potensi Gap (Revisi Terpadu Table B/C F-ADM-04) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-900">Frekuensi Observasi Per Bulan &amp; Rentang Cakupan Waktu (F-ADM-04)</h3>
                <p class="text-slate-500">Total {{ $monthlyFreq->count() }} bulan observasi terdeteksi ({{ $monthlyFreq->first()?->ym ?? '-' }} s.d. {{ $monthlyFreq->last()?->ym ?? '-' }}). Berguna untuk menilai kecukupan seri sebelum agregasi &amp; split 70:30.</p>
            </div>
            <a href="{{ route('admin.date-gaps') }}" class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 font-semibold hover:bg-amber-100">
                Cek Potensi Gap Harian &rarr;
            </a>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-6 md:grid-cols-12 gap-2">
            @foreach ($monthlyFreq as $mf)
                <div class="p-2 rounded-lg border border-slate-200 bg-slate-50 text-center">
                    <div class="font-mono text-[10px] text-slate-500">{{ $mf->ym }}</div>
                    <div class="font-bold text-indigo-700 text-xs">{{ number_format($mf->total, 0, ',', '.') }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-5 text-xs">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-sm text-slate-900">Statistik &amp; Anomali Kolom: <span class="font-mono text-indigo-600">{{ $selectedCol }}</span></h3>
            @if ($compare)
                <span class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 font-semibold">Perbandingan: {{ $activeDataset->versi }} vs v2.1 (Cakupan penuh 2023–2025)</span>
            @endif
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Nilai Kosong</div>
                <div class="text-base font-bold text-slate-900 mt-0.5">{{ number_format($colStats['kosong'], 0, ',', '.') }} ({{ $colStats['persen_kosong'] }})</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Nilai Unik / Variasi Tulisan</div>
                <div class="text-base font-bold text-slate-900 mt-0.5">{{ number_format($colStats['unik'], 0, ',', '.') }} variasi</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Rentang Min &ndash; Maks</div>
                <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $colStats['min'] }} s.d. {{ $colStats['maks'] }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Nilai di Luar Rentang</div>
                <div class="text-base font-bold text-rose-600 mt-0.5">{{ number_format($colStats['luar_rentang'], 0, ',', '.') }} baris anomali</div>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
            <strong>Deteksi Tipe Data &amp; Format Campuran:</strong> {{ $colStats['tipe_campuran'] }}
        </div>

        <div>
            <div class="font-bold text-slate-700 mb-2">Visual Distribusi Nilai pada Kolom {{ $selectedCol }} (%)</div>
            <div class="space-y-2">
                @foreach ($colStats['dist'] as $i => $pct)
                    <div class="flex items-center gap-3">
                        <div class="w-36 text-slate-600 font-medium truncate">{{ $colStats['labels'][$i] ?? '-' }}</div>
                        <div class="flex-1 bg-slate-100 h-4 rounded-full overflow-hidden">
                            <div class="bg-indigo-600 h-full rounded-full" style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                        <div class="w-12 text-right font-bold text-slate-800">{{ $pct }}%</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div>
            <div class="font-bold text-slate-700 mb-2">Contoh Baris Bermasalah pada Dataset Mentah</div>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="p-2.5">ID_Laporan</th>
                            <th class="p-2.5">Nilai Mentah Terbaca</th>
                            <th class="p-2.5">Jenis Temuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono">
                        @foreach ($sampleIssues as $s)
                            <tr>
                                <td class="p-2.5">{{ $s['id'] }}</td>
                                <td class="p-2.5 text-rose-600">{{ $s['val'] }}</td>
                                <td class="p-2.5 font-sans">{{ $s['note'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
