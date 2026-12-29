@extends('layouts.analis')
@section('title', 'Review & Publikasi ke Pimpinan')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Publikasi ke Portal Pimpinan (Alur Sederhana)</span>
        <h1 class="text-2xl font-bold text-slate-900">Review &amp; Publikasi Proyeksi ke Pimpinan</h1>
        <p class="text-xs text-slate-500">Analis meninjau hasil 12 model (V1, V2, V3 &times; Kasus &amp; Kerugian), lalu mempublikasikan proyeksi Minggu 1–4 &amp; Skenario 2026–2035 secara transparan kepada Pimpinan.</p>
    </div>

    @if ($selectedBatch)
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <span class="font-mono font-bold text-base text-indigo-700">{{ $selectedBatch->batch_id }}</span>
                    <span class="ml-2 px-3 py-0.5 rounded-full font-bold {{ $selectedBatch->publication_status === 'Published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        Status: {{ $selectedBatch->publication_status }}
                    </span>
                </div>
                <div class="text-slate-500">Dataset: <strong>{{ $selectedBatch->dataset_kode }}</strong> &bull; Horizon: <strong>{{ $selectedBatch->start_year }}–{{ $selectedBatch->start_year + max(1, (int)$selectedBatch->yearly_horizon) - 1 }}</strong></div>
            </div>

            <form method="POST" action="{{ route('analis.review-publikasi.publish', $selectedBatch) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Ringkasan Temuan Eksekutif</label>
                    <textarea name="ringkasan_temuan" rows="3" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">{{ old('ringkasan_temuan', $selectedBatch->ringkasan_temuan) }}</textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Catatan Keterbatasan &amp; Label Proyeksi / Skenario</label>
                    <textarea name="keterbatasan" rows="3" required class="w-full px-3 py-2 border border-slate-300 rounded-xl">{{ old('keterbatasan', $selectedBatch->keterbatasan) }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow">
                        Publikasikan ke Pimpinan Sekarang
                    </button>
                </div>
            </form>

            @if ($selectedBatch->publication_status === 'Published')
                <form method="POST" action="{{ route('analis.review-publikasi.withdraw', $selectedBatch) }}" class="border-t border-slate-100 pt-4 flex flex-wrap gap-2 items-center justify-between">
                    @csrf
                    <input type="text" name="alasan_tarik" placeholder="Alasan penarikan publikasi..." required class="flex-1 min-w-[220px] px-3 py-2 border border-rose-300 rounded-lg">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">Tarik Publikasi</button>
                </form>
            @endif
        </div>
    @else
        <div class="bg-white p-6 rounded-2xl border border-slate-200 text-xs text-slate-500">Belum ada batch proyeksi yang tersedia. Silakan jalankan pelatihan atau prediksi terlebih dahulu.</div>
    @endif
</div>
@endsection
