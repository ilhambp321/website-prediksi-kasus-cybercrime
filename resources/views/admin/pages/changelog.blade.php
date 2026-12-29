@extends('layouts.admin')
@section('title', 'Log Perubahan Sel (F-ADM-13)')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-13</span>
            <h1 class="text-2xl font-bold text-slate-900">Log Perubahan Tingkat Sel (Cell-Level)</h1>
            <p class="text-xs text-slate-500">Data riil dari sheet <code>Log_Pengisian</code> ({{ number_format($logs->total(), 0, ',', '.') }} entri). Setiap sel mencatat nilai lama, baru, aturan, waktu, dan pelaksana.</p>
        </div>
        <a href="{{ route('admin.changelog.export') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold flex items-center gap-2">
            Ekspor Log Perubahan (CSV)
        </a>
    </div>

    <form method="GET" action="{{ route('admin.changelog') }}" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap gap-3 text-xs">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari ID_Laporan (mis. CC-2023)..." class="px-3 py-2 border border-slate-300 rounded-lg flex-1 min-w-[200px]">
        <select name="kolom" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg">
            <option value="Semua" @selected($kolom === 'Semua')>Semua Kolom</option>
            @foreach ($distinctCols as $c)
                <option value="{{ $c }}" @selected($kolom === $c)>{{ $c }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Cari</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">ID Baris</th>
                    <th class="p-3.5">Nama Kolom</th>
                    <th class="p-3.5">Nilai Lama</th>
                    <th class="p-3.5">Nilai Baru</th>
                    <th class="p-3.5">Metode / Kode Aturan</th>
                    <th class="p-3.5">Waktu &amp; Pelaksana</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($logs as $l)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-mono font-bold text-slate-900">{{ $l->id_laporan }}</td>
                        <td class="p-3.5 font-mono text-indigo-700">{{ $l->kolom }}</td>
                        <td class="p-3.5 font-mono text-rose-600">{{ $l->nilai_lama }}</td>
                        <td class="p-3.5 font-mono text-emerald-700 font-bold">{{ $l->nilai_baru }}</td>
                        <td class="p-3.5">{{ $l->aturan }}</td>
                        <td class="p-3.5 text-slate-500">
                            {{ $l->waktu_ubah?->format('d M Y, H:i') }} WIB<br>
                            <span class="font-semibold text-slate-700">{{ $l->pelaksana }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-3 bg-slate-50 border-t border-slate-200 text-xs">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
