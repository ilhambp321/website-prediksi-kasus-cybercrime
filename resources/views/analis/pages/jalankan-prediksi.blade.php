@extends('layouts.analis')
@section('title', 'Jalankan Prediksi (1–10 Tahun)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Eksekusi Proyeksi • 2026–2035</span>
        <h1 class="text-2xl font-bold text-slate-900">Jalankan Prediksi (Dataset V1, V2, V3 &bull; Kasus &amp; Kerugian)</h1>
        <p class="text-xs text-slate-500">Menghasilkan proyeksi Minggu 1–4 (Januari–Desember) hingga 5–10 tahun ke depan (2026–2035) untuk target <code>Total_Kasus</code> dan <code>Jumlah_Kerugian_Rp</code>.</p>
    </div>

    <form method="POST" action="{{ route('analis.jalankan-prediksi.run') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label class="block font-bold text-slate-800 mb-2">Pilih Dataset (Terpisah)</label>
                <div class="space-y-1.5">
                    @foreach ($datasetSpecs as $code => $spec)
                        <label class="flex items-center gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="datasets[]" value="{{ $code }}" checked class="w-4 h-4 accent-indigo-600">
                            <span><strong>{{ $code }}</strong> &mdash; {{ implode(', ', $spec['dims']) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Mode Pembagian Train/Test</label>
                    <select name="split_mode" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                        <option value="csv">Split CSV Bawaan 70:30</option>
                        <option value="chronological">Split Kronologis 70:30</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Horizon Proyeksi</label>
                    <select name="end_year" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                        <option value="2035">10 Tahun (2026–2035) — Skenario Jangka Panjang</option>
                        <option value="2030">5 Tahun (2026–2030) — Skenario Menengah</option>
                        <option value="2026">1 Tahun (2026) — Jangka Pendek</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col justify-between p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div class="space-y-2">
                    <div class="font-bold text-slate-900">Target &amp; Publikasi</div>
                    <p class="text-[11px] text-slate-600">Target aktif: <strong>Total_Kasus</strong> &amp; <strong>Jumlah_Kerugian_Rp</strong> (dengan <code>log1p</code>). Algoritma: Linear Regression (min 0) &amp; Random Forest.</p>
                    <label class="flex items-center gap-2 font-semibold text-indigo-800 cursor-pointer pt-1">
                        <input type="checkbox" name="publish_immediately" value="1" class="w-4 h-4 accent-indigo-600">
                        <span>Langsung Publikasikan ke Pimpinan</span>
                    </label>
                </div>
                <button type="submit" class="w-full mt-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                    Jalankan Prediksi Sekarang
                </button>
            </div>
        </div>
    </form>

    @if ($selectedBatch)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-mono font-bold text-indigo-700 text-sm">{{ $selectedBatch->batch_id }}</span>
                    <span class="ml-2 px-2.5 py-0.5 rounded-full font-bold {{ $selectedBatch->publication_status === 'Published' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $selectedBatch->publication_status }}</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('analis.prediksi-mingguan', ['batch' => $selectedBatch->batch_id]) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Lihat Mingguan M1–M4</a>
                    <a href="{{ route('analis.prediksi-bulanan', ['batch' => $selectedBatch->batch_id]) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold">Lihat Bulanan</a>
                    <a href="{{ route('analis.prediksi-tahunan', ['batch' => $selectedBatch->batch_id]) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold">Lihat Skenario 2026–2035</a>
                    <a href="{{ route('analis.review-publikasi', ['batch' => $selectedBatch->batch_id]) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold">Publikasikan ke Pimpinan</a>
                </div>
            </div>
            <p class="text-slate-600">{{ $selectedBatch->ringkasan_temuan }}</p>
            <p class="text-[11px] text-amber-800 bg-amber-50 p-2.5 rounded-lg border border-amber-200"><strong>Keterbatasan:</strong> {{ $selectedBatch->keterbatasan }}</p>
        </div>
    @endif
</div>
@endsection
