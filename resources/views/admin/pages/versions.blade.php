@extends('layouts.admin')
@section('title', 'Manajemen Dataset & Versi (F-ADM-03 / 3.3)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Dataset &bull; F-ADM-03 / Bagian 3.3</span>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Dataset, Versi &amp; Penetapan Dataset Resmi</h1>
            <p class="text-xs text-slate-500">Status standar: <code>Uploaded &rarr; Validating &rarr; Validated &rarr; Approved/Official</code>, <code>Rejected</code>, atau <code>Archived</code>. Perubahan dataset resmi selalu tercatat.</p>
        </div>
        <a href="{{ route('admin.upload') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">+ Unggah Dataset Baru</a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">ID &amp; Versi</th>
                    <th class="p-3.5">Nama Berkas &amp; Sumber</th>
                    <th class="p-3.5">Periode Data</th>
                    <th class="p-3.5">Baris / Kolom / Ukuran</th>
                    <th class="p-3.5">Pengunggah &amp; Tanggal</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($datasets as $ds)
                    @php
                        $stdStatus = $ds->status_std ?: \App\Support\ArtifactStatus::mapDatasetStatusLabel($ds->status);
                        $sizeMb = $ds->ukuran_bytes > 0 ? number_format($ds->ukuran_bytes / 1048576, 2, ',', '.') . ' MB' : '4,60 MB';
                    @endphp
                    <tr class="{{ $ds->aktif ? 'bg-indigo-50/40' : 'hover:bg-slate-50' }}">
                        <td class="p-3.5">
                            <div class="font-mono font-bold text-indigo-700">{{ $ds->kode }} &bull; {{ $ds->versi }}</div>
                            @if ($ds->parent_version_id)
                                <div class="text-[10px] text-slate-400">Induk ID: #{{ $ds->parent_version_id }}</div>
                            @endif
                            @if ($ds->aktif)
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-bold">RESMI AKTIF</span>
                            @endif
                        </td>
                        <td class="p-3.5">
                            <div class="font-semibold text-slate-900">{{ $ds->nama_berkas }}</div>
                            <div class="text-[11px] text-slate-500">Sumber: {{ $ds->sumber ?? 'Portal Cybercrime' }} &bull; Format: <strong>{{ $ds->format_berkas ?? 'XLSX' }}</strong></div>
                            <div class="text-[10px] font-mono text-slate-400">{{ $ds->checksum }}</div>
                        </td>
                        <td class="p-3.5 font-mono text-[11px] text-slate-700">
                            {{ $ds->periode_mulai?->format('Y-m-d') ?? '2023-01-01' }}<br>s.d. {{ $ds->periode_selesai?->format('Y-m-d') ?? '2025-12-31' }}
                        </td>
                        <td class="p-3.5 font-mono text-[11px]">
                            RAW: <strong>{{ number_format($ds->baris_raw, 0, ',', '.') }}</strong> | CLEAN: <strong class="text-emerald-700">{{ number_format($ds->baris_clean, 0, ',', '.') }}</strong>
                            <div class="text-slate-500">{{ $ds->jumlah_kolom ?? 13 }} Kolom &bull; {{ $sizeMb }}</div>
                        </td>
                        <td class="p-3.5 text-slate-600">
                            <div class="font-semibold">{{ $ds->pengunggah }}</div>
                            <div class="text-[11px] text-slate-400">{{ $ds->waktu_unggah?->format('d M Y, H:i') }} WIB</div>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ \App\Support\ArtifactStatus::statusBadgeClass($stdStatus) }}">
                                {{ $stdStatus }}
                            </span>
                            <div class="text-[10px] text-slate-400 mt-1">({{ $ds->status }})</div>
                        </td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                @if (!$ds->aktif)
                                    <form method="POST" action="{{ route('admin.versions.activate', $ds) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Tetapkan Resmi</button>
                                    </form>
                                    @if ($ds->status !== 'Arsip')
                                        <form method="POST" action="{{ route('admin.versions.archive', $ds) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-amber-300 text-amber-800 hover:bg-amber-50 font-semibold">Arsipkan</button>
                                        </form>
                                    @endif
                                @endif
                                <a href="{{ route('admin.versions.download', $ds) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-100 font-semibold">Unduh RAW</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Perbandingan Ringkas Antarversi</h3>
            @if ($vA && $vB)
                <form method="GET" action="{{ route('admin.versions') }}" class="grid grid-cols-2 gap-3">
                    <select name="vA" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-lg font-semibold">
                        @foreach ($datasets as $ds)
                            <option value="{{ $ds->id }}" @selected($vA->id === $ds->id)>{{ $ds->versi }}</option>
                        @endforeach
                    </select>
                    <select name="vB" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-lg font-semibold">
                        @foreach ($datasets as $ds)
                            <option value="{{ $ds->id }}" @selected($vB->id === $ds->id)>{{ $ds->versi }}</option>
                        @endforeach
                    </select>
                </form>
                @php
                    $diffRaw = $vA->baris_raw - $vB->baris_raw;
                    $diffClean = $vA->baris_clean - $vB->baris_clean;
                @endphp
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex justify-between"><span>Selisih Jumlah Baris Sumber:</span><strong>{{ ($diffRaw >= 0 ? '+' : '') . number_format($diffRaw, 0, ',', '.') }} baris</strong></div>
                    <div class="flex justify-between"><span>Selisih Jumlah Baris CLEAN:</span><strong>{{ ($diffClean >= 0 ? '+' : '') . number_format($diffClean, 0, ',', '.') }} baris</strong></div>
                    <div class="flex justify-between"><span>Perubahan Struktur Kolom:</span><span class="text-emerald-700 font-semibold">Standar 15 Kolom CSV Bersih</span></div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500">
                    Belum ada versi dataset tersimpan untuk dibandingkan.
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Penelusuran Hubungan Versi &amp; Turunan</h3>
            @if ($vA)
                <p class="text-slate-500">Jejak relasi versi <strong>{{ $vA->versi }}</strong> ke agregat, fitur, manifest split 70:30, dan 4 model:</p>
                @php $vSplits = $splits->where('dataset_version_id', $vA->id); @endphp
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-1">
                    <div class="p-3 rounded-xl bg-sky-50 border border-sky-200"><div class="text-[10px] font-bold uppercase text-sky-700">1. CLEAN CSV</div><div class="font-bold text-slate-900 mt-0.5">{{ $vA->versi }}</div><div class="text-[11px] text-slate-500">{{ number_format($vA->baris_clean, 0, ',', '.') }} baris</div></div>
                    <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200"><div class="text-[10px] font-bold uppercase text-indigo-700">2. Agregat</div><div class="font-bold text-slate-900 mt-0.5">{{ !empty($vA->agregat_terkait) ? implode(', ', $vA->agregat_terkait) : 'Siap' }}</div><div class="text-[11px] text-slate-500">Harian / Mgg / Bln</div></div>
                    <div class="p-3 rounded-xl bg-violet-50 border border-violet-200"><div class="text-[10px] font-bold uppercase text-violet-700">3. Fitur</div><div class="font-bold text-slate-900 mt-0.5">{{ $vSplits->pluck('feature_dataset_id')->unique()->implode(', ') ?: 'FTR-MINGGUAN-V3' }}</div><div class="text-[11px] text-slate-500">Lag 1..4 / 1..3</div></div>
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200"><div class="text-[10px] font-bold uppercase text-amber-800">4. Split 70:30</div><div class="font-bold text-slate-900 mt-0.5">{{ $vSplits->pluck('split_id')->implode(', ') ?: 'SPL-2026-02' }}</div><div class="text-[11px] text-slate-500">Kronologis</div></div>
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-[10px] font-bold uppercase text-emerald-700">5. 4 Model</div><div class="font-bold text-slate-900 mt-0.5">{{ !empty($vA->model_terkait) ? implode(', ', $vA->model_terkait) : 'LR & RF' }}</div><div class="text-[11px] text-slate-500">Mgg / Bln (Eksp)</div></div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-slate-500">
                    Belum ada jejak relasi versi karena belum ada dataset terunggah.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
