@extends('layouts.admin')
@section('title', 'Audit Log Immutable (F-ADM-21 / 3.15)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Audit &amp; Operasional &bull; F-ADM-21 / Bagian 3.15</span>
            <h1 class="text-2xl font-bold text-slate-900">Audit Log Sistem (WORM / Immutable)</h1>
            <p class="text-xs text-slate-500">Mencatat pengguna, peran, aktivitas, objek, waktu, alamat IP, serta perubahan dataset, hak akses, konfigurasi, backup, restore, dan status publikasi.</p>
        </div>
        <a href="{{ route('admin.audit-log.export') }}" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm">
            Ekspor CSV Audit Log
        </a>
    </div>

    <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex items-center justify-between">
        <span><strong>Mode Integritas WORM (Write-Once-Read-Many):</strong> Catatan audit bersifat hanya-baca dan terlindungi dari modifikasi atau penghapusan.</span>
        <span class="font-mono font-bold">Total Entri: {{ $logs->total() }}</span>
    </div>

    {{-- Filter Lengkap: Pengguna, Role, Tanggal, Aktivitas, Objek (3.15) --}}
    <form method="GET" action="{{ route('admin.audit-log') }}" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-center text-xs">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari aktivitas / aksi..." class="px-3 py-2 border border-slate-300 rounded-lg">
        <input type="text" name="objek" value="{{ $objek ?? '' }}" placeholder="Filter objek..." class="px-3 py-2 border border-slate-300 rounded-lg">
        <select name="pengguna" class="px-3 py-2 border border-slate-300 rounded-lg">
            <option value="Semua">Semua Pengguna</option>
            @foreach ($actors as $actor)
                <option value="{{ $actor }}" @selected($pengguna === $actor)>{{ $actor }}</option>
            @endforeach
        </select>
        <select name="peran" class="px-3 py-2 border border-slate-300 rounded-lg">
            <option value="Semua">Semua Role</option>
            @foreach ($roles ?? ['Admin', 'Analis', 'Pimpinan'] as $rl)
                <option value="{{ $rl }}" @selected(($peran ?? 'Semua') === $rl)>{{ $rl }}</option>
            @endforeach
        </select>
        <div class="flex gap-1.5">
            <input type="date" name="tanggal_dari" value="{{ $tanggalDari ?? '' }}" class="w-1/2 px-2 py-2 border border-slate-300 rounded-lg" title="Dari tanggal">
            <input type="date" name="tanggal_sampai" value="{{ $tanggalSampai ?? '' }}" class="w-1/2 px-2 py-2 border border-slate-300 rounded-lg" title="Sampai tanggal">
        </div>
        <div class="flex gap-1.5">
            <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Filter</button>
            <a href="{{ route('admin.audit-log') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 font-semibold">Reset</a>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode &amp; Waktu</th>
                    <th class="p-3.5">Pengguna, Role &amp; IP</th>
                    <th class="p-3.5">Aktivitas</th>
                    <th class="p-3.5">Objek</th>
                    <th class="p-3.5">Sebelum &rarr; Sesudah (Hasil)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3.5 whitespace-nowrap"><div class="font-mono font-bold text-indigo-700">{{ $log->kode }}</div><div class="text-[11px] text-slate-500">{{ $log->waktu }}</div></td>
                        <td class="p-3.5 whitespace-nowrap"><div class="font-bold text-slate-900">{{ $log->pengguna }}</div><div class="text-[11px] text-slate-500">{{ $log->peran }} &bull; <span class="font-mono">{{ $log->ip }}</span></div></td>
                        <td class="p-3.5 font-semibold text-slate-800">{{ $log->aksi }}</td>
                        <td class="p-3.5 text-slate-700">{{ $log->objek }}</td>
                        <td class="p-3.5 text-[11px]"><span class="text-slate-400 line-through mr-1">{{ $log->sebelum }}</span><span class="text-emerald-700 font-semibold">&rarr; {{ $log->sesudah }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-slate-400">Tidak ada catatan audit yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>
@endsection
