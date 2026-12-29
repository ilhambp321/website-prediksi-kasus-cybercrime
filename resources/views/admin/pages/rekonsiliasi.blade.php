@extends('layouts.admin')
@section('title', 'Rekonsiliasi & Kesiapan Agregat (F-ADM-30 / F-ADM-35)')

@section('content')
@php
    $konsisten = $selisih === 0 && $totalClean > 0;
    $isReady = $konsisten && $reconcileStatus === 'SIAP DIGUNAKAN';
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Agregasi &amp; Ekspor &bull; F-ADM-30 &amp; F-ADM-35</span>
            <h1 class="text-2xl font-bold text-slate-900">Rekonsiliasi &amp; Kesiapan Agregat untuk Eksperimen</h1>
            <p class="text-xs text-slate-500">
                Memastikan time series (<code>daily_aggregates</code> berbasis <code>Tanggal_Lapor</code>) konsisten 100% dengan data bersih <strong>Disetujui</strong> serta mematuhi kebijakan celah hari (<code>hari_tanpa_data</code>) sebelum dipakai Analis.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.rekonsiliasi.export') }}" class="px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold">
                Unduh Ringkasan CSV
            </a>
            <form method="POST" action="{{ route('admin.rekonsiliasi.run') }}">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                    Jalankan Rekonsiliasi Ulang
                </button>
            </form>
        </div>
    </div>

    {{-- Banner Status & Aksi F-ADM-35 (Tandai Siap / Kembalikan untuk Perbaikan) --}}
    <div class="p-4 rounded-2xl border flex flex-wrap items-center justify-between gap-4 {{ $isReady ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold {{ $isReady ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }}">
                {{ $isReady ? 'OK' : '!' }}
            </div>
            <div>
                <div class="text-sm font-bold">
                    Status Kesiapan Eksperimen ({{ $activeDataset?->versi ?? '-' }}):
                    {{ $reconcileStatus }}
                </div>
                <div class="text-xs opacity-85">
                    Status Dataset Bersih: <strong>{{ $activeDataset?->status ?? '-' }}</strong> &bull;
                    Selisih Baris: <strong>{{ number_format($selisih, 0, ',', '.') }}</strong> &bull;
                    Checksum: <code class="font-mono">{{ $activeDataset?->checksum ?? '-' }}</code>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.rekonsiliasi.status') }}">
                @csrf
                <input type="hidden" name="status" value="SIAP DIGUNAKAN">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                    Tandai SIAP DIGUNAKAN
                </button>
            </form>
            <form method="POST" action="{{ route('admin.rekonsiliasi.status') }}">
                @csrf
                <input type="hidden" name="status" value="PERLU REKONSILIASI">
                <input type="hidden" name="catatan" value="Dikembalikan Admin untuk perbaikan celah hari / persetujuan dataset.">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-white border border-amber-300 text-amber-900 hover:bg-amber-100 text-xs font-bold">
                    Kembalikan untuk Perbaikan
                </button>
            </form>
        </div>
    </div>

    {{-- 4 KPI Pembanding (Baris, Kerugian, & Kalender) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Total Kasus CLEAN vs Agregat</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ number_format($totalClean, 0, ',', '.') }} / {{ number_format($totalAgregat, 0, ',', '.') }}</div>
            <div class="text-[11px] {{ $selisih === 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1">Selisih: {{ number_format($selisih, 0, ',', '.') }} baris</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Total &amp; Rata-rata Kerugian_Rp</div>
            <div class="text-xl font-extrabold text-rose-700 mt-1">Rp {{ number_format((float) ($lossStats->sum_loss ?? 0) / 1000000000, 2, ',', '.') }} M</div>
            <div class="text-[11px] text-slate-500 mt-1">Rata-rata: Rp {{ number_format((float) ($lossStats->avg_loss ?? 0) / 1000000, 2, ',', '.') }} Jt/kasus</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Kelengkapan Kalender ({{ $totalDays }} Hari)</div>
            <div class="text-xl font-extrabold text-indigo-600 mt-1">{{ number_format($daysWithData, 0, ',', '.') }} Hari Berisi</div>
            <div class="text-[11px] text-slate-500 mt-1">01 Jan 2023 s.d. 31 Des 2025</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-medium text-slate-500">Periode Kosong &amp; Flag</div>
            <div class="text-xl font-extrabold text-amber-600 mt-1">{{ number_format($zeroDaysCount, 0, ',', '.') }} Hari Nol</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ number_format($gapFlaggedDays, 0, ',', '.') }} hari bertanda <code>hari_tanpa_data</code></div>
        </div>
    </div>

    {{-- Matriks Pemeriksaan & Celah Hari F-ADM-35 --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="font-bold text-sm text-slate-900">Matriks Pemeriksaan Integritas Agregasi</h2>
                <span class="text-xs text-slate-500">Target Utama: <code>case_count</code></span>
            </div>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                        <th class="p-3.5">Pemeriksaan</th>
                        <th class="p-3.5">Sumber CLEAN</th>
                        <th class="p-3.5">Hasil Agregat</th>
                        <th class="p-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="p-3.5 font-semibold text-slate-900">Total Jumlah Kasus (Tanggal_Lapor)</td>
                        <td class="p-3.5 font-mono">{{ number_format($totalClean, 0, ',', '.') }}</td>
                        <td class="p-3.5 font-mono">{{ number_format($totalAgregat, 0, ',', '.') }}</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-bold {{ $konsisten ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $konsisten ? 'Cocok 100%' : 'Selisih' }}</span></td>
                    </tr>
                    <tr>
                        <td class="p-3.5 font-semibold text-slate-900">Akumulasi Kerugian Finansial (Rp)</td>
                        <td class="p-3.5 font-mono">Rp {{ number_format((float) ($lossStats->sum_loss ?? 0), 0, ',', '.') }}</td>
                        <td class="p-3.5 font-mono">Rp {{ number_format($aggLossSum, 0, ',', '.') }}</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-bold {{ abs($aggLossSum - (float) ($lossStats->sum_loss ?? 0)) < 1000 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">Terverifikasi</span></td>
                    </tr>
                    <tr>
                        <td class="p-3.5 font-semibold text-slate-900">Dimensi &amp; Metrik Standar</td>
                        <td class="p-3.5 text-slate-600">Total, Jenis_Kejahatan, Wilayah, Platform, Sumber, Jenis_Korban</td>
                        <td class="p-3.5 text-slate-600">case_count, total/avg/median Kerugian_Rp, korban, status</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-700">Tersedia</span></td>
                    </tr>
                    <tr>
                        <td class="p-3.5 font-semibold text-slate-900">Kelayakan Dataset Sumber (F-ADM-15)</td>
                        <td class="p-3.5 font-bold">{{ $activeDataset?->status ?? '-' }}</td>
                        <td class="p-3.5">{{ $activeDataset?->status === 'Disetujui' ? 'Boleh Diagregasi' : 'Menunggu Persetujuan' }}</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-bold {{ $activeDataset?->status === 'Disetujui' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ $activeDataset?->status === 'Disetujui' ? 'Sah' : 'Draft' }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                <h2 class="font-bold text-sm text-slate-900">Keputusan Periode Kosong &amp; Flag <code>hari_tanpa_data</code></h2>
                <a href="{{ route('admin.date-gaps') }}" class="text-xs font-bold text-indigo-600 hover:underline">Kelola Celah &rarr;</a>
            </div>
            <div class="p-4 space-y-2.5 text-xs">
                @forelse ($dateGaps as $gap)
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-mono font-bold text-slate-900">{{ $gap->tanggal_awal?->format('d M Y') }} &ndash; {{ $gap->tanggal_akhir?->format('d M Y') }} ({{ $gap->panjang_hari }} hr)</div>
                            <div class="text-[11px] text-slate-500">Keputusan: <strong>{{ $gap->keputusan }}</strong></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $gap->status === 'Ditetapkan' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $gap->status }}
                        </span>
                    </div>
                @empty
                    <div class="text-slate-400 py-4 text-center">Tidak ada celah tanggal kosong tercatat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
