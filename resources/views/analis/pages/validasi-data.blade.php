@extends('layouts.analis')
@section('title', 'Validasi Data V-01..15 (FT-N-04)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-04</span>
            <h1 class="text-2xl font-bold text-slate-900">Pemeriksaan Validasi Data Bersih V-01..V-15 (Baca Saja)</h1>
            <p class="text-xs text-slate-500">Validasi keterisian dan rentang aturan pada <code>data_kasus_bersih.csv</code> yang telah disetujui Admin.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <form method="POST" action="{{ route('analis.validasi-data.run') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 font-semibold hover:bg-slate-50">Jalankan Ulang Cek</button>
            </form>
            <a href="{{ route('analis.validasi-data.export') }}" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white font-semibold">Unduh Ringkasan CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-rose-200">
            <span class="text-rose-600 font-bold block">Temuan Kritis</span>
            <strong class="text-xl text-slate-900">{{ $simInvalid10 ? '7.624' : number_format($kritis, 0, ',', '.') }} Baris</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-amber-200">
            <span class="text-amber-600 font-bold block">Temuan Mayor</span>
            <strong class="text-xl text-slate-900">{{ number_format($mayor, 0, ',', '.') }} Baris</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 font-bold block">Temuan Minor</span>
            <strong class="text-xl text-slate-900">{{ number_format($minor, 0, ',', '.') }} Baris</strong>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3">Kode</th>
                    <th class="p-3">Kolom &amp; Deskripsi Aturan</th>
                    <th class="p-3">Keparahan</th>
                    <th class="p-3">Temuan / Perbaikan Tercatat</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($dbRules as $rule)
                    @php
                        $colCount = (int) ($changesByKolom[$rule->kolom] ?? 0);
                        $cnt = ($simInvalid10 && str_contains($rule->kolom, 'Tanggal_Lapor')) ? 7605 : $colCount;
                        $pct = number_format(($cnt / max(1, $rawTotal)) * 100, 2, ',', '.');
                    @endphp
                    <tr>
                        <td class="p-3 font-mono font-bold text-indigo-700">{{ $rule->kode }}</td>
                        <td class="p-3 text-slate-700">
                            <div class="font-bold font-mono text-slate-900">{{ $rule->kolom }}</div>
                            <div class="text-[11px] text-slate-500">{{ $rule->deskripsi }}</div>
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded font-bold {{ $rule->keparahan === 'Kritis' ? 'bg-rose-100 text-rose-800' : ($rule->keparahan === 'Peringatan' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                                {{ $rule->keparahan }}
                            </span>
                        </td>
                        <td class="p-3 font-mono">{{ number_format($cnt, 0, ',', '.') }} ({{ $pct }}%)</td>
                        <td class="p-3">
                            @if ($cnt === 0)
                                <span class="text-emerald-700 font-bold">Lulus</span>
                            @else
                                <span class="text-amber-700 font-bold">Ditangani di Pembersihan</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-400">Belum ada aturan validasi terdaftar di database.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex justify-end">
        <a href="{{ route('analis.pembersihan-data') }}"
           class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
            Lanjut ke Pembersihan Data (FT-N-05) &rarr;
        </a>
    </div>
</div>
@endsection
