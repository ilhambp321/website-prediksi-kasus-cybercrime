@extends('layouts.analis')
@section('title', 'Riwayat Prediksi & Batch (Opsional)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Riwayat Prediksi (Opsional)</span>
        <h1 class="text-2xl font-bold text-slate-900">Riwayat Batch Prediksi &amp; Unduhan Excel</h1>
        <p class="text-xs text-slate-500">Daftar seluruh batch pelatihan &amp; proyeksi 2026–2035 (V1, V2, V3) beserta tautan melihat rincian Mingguan, Bulanan, dan Unduh Excel.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <th class="p-3.5">Kode Batch</th>
                    <th class="p-3.5">Dataset</th>
                    <th class="p-3.5">Horizon</th>
                    <th class="p-3.5">Status Publikasi</th>
                    <th class="p-3.5">Dibuat Pada</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($batches as $b)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $b->batch_id }}</td>
                        <td class="p-3.5 font-semibold">{{ $b->dataset_kode }}</td>
                        <td class="p-3.5">{{ $b->start_year }}–{{ $b->start_year + max(1, (int)$b->yearly_horizon) - 1 }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] {{ $b->publication_status === 'Published' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">{{ $b->publication_status }}</span>
                        </td>
                        <td class="p-3.5 font-mono text-slate-500">{{ $b->created_at?->format('d M Y H:i') }}</td>
                        <td class="p-3.5 text-right space-x-1 whitespace-nowrap">
                            <a href="{{ route('analis.prediksi-mingguan', ['batch' => $b->batch_id]) }}" class="px-2.5 py-1 rounded border border-slate-300 font-semibold hover:bg-slate-50">Mingguan</a>
                            <a href="{{ route('analis.prediksi-tahunan', ['batch' => $b->batch_id]) }}" class="px-2.5 py-1 rounded border border-slate-300 font-semibold hover:bg-slate-50">2026–2035</a>
                            <a href="{{ route('analis.laporan-teknis.excel', $b) }}" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Excel (.xlsx)</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada riwayat batch prediksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
