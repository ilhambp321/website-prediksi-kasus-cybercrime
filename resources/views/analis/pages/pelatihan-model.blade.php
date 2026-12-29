@extends('layouts.analis')
@section('title', 'Pelatihan 12 Model (LR & RF)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pelatihan Model • Linear Regression &amp; Random Forest</span>
        <h1 class="text-2xl font-bold text-slate-900">Pelatihan 12 Model (V1, V2, V3 &times; 2 Target &times; 2 Algoritma)</h1>
        <p class="text-xs text-slate-500">Melatih model Linear Regression dan Random Forest secara terpisah pada Dataset V1, V2, dan V3 untuk target <code>Total_Kasus</code> serta <code>Jumlah_Kerugian_Rp</code> (memakai <code>log1p</code>). Status pelatihan tampil langsung di halaman ini.</p>
    </div>

    {{-- Form Latih 12 Model --}}
    <form method="POST" action="{{ route('analis.pelatihan-model.train') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
        @csrf
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label class="block font-bold text-slate-800 mb-2">1. Pilih Dataset yang Dilatih</label>
                <div class="space-y-1.5">
                    @foreach ($datasetSpecs as $code => $spec)
                        <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                            <input type="checkbox" name="datasets[]" value="{{ $code }}" checked class="w-4 h-4 accent-indigo-600">
                            <span><strong>{{ $code }}</strong> &mdash; {{ implode(', ', $spec['dims']) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-800 mb-2">2. Metode Pembagian Data</label>
                <select name="split_mode" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                    <option value="csv" @selected($splitMode === 'csv')>Split Bawaan CSV 70:30 (Acak per Minggu)</option>
                    <option value="chronological" @selected($splitMode === 'chronological')>Split Kronologis 70:30 (Urutan Waktu)</option>
                </select>
                <p class="text-[11px] text-slate-500 mt-2">Sistem melatih kedua target (<code>Total_Kasus</code> &amp; <code>Jumlah_Kerugian_Rp</code> dengan <code>log1p</code>) serta kedua algoritma (LR &amp; RF).</p>
            </div>

            <div>
                <label class="block font-bold text-slate-800 mb-2">3. Horizon Proyeksi Akhir</label>
                <select name="end_year" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                    <option value="2035">10 Tahun ke Depan (2026–2035)</option>
                    <option value="2030">5 Tahun ke Depan (2026–2030)</option>
                    <option value="2026">1 Tahun ke Depan (2026)</option>
                </select>
                <button type="submit" class="w-full mt-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                    Latih Model LR &amp; RF Sekarang
                </button>
            </div>
        </div>
    </form>

    {{-- Status & Daftar 12 Model --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-900 text-sm">Status Pelatihan &amp; Artefak 12 Model Aktif</h2>
            <a href="{{ route('analis.pengujian-test') }}" class="text-indigo-600 font-semibold hover:underline">Lanjut ke Pengujian TEST &rarr;</a>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <th class="p-3">Kode Model</th>
                    <th class="p-3">Dataset</th>
                    <th class="p-3">Target</th>
                    <th class="p-3">Algoritma</th>
                    <th class="p-3">Parameter</th>
                    <th class="p-3">Terakhir Dilatih</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($models as $m)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3 font-mono font-bold text-indigo-700">{{ $m->kode }}</td>
                        <td class="p-3 font-bold">{{ $m->dataset_code }}</td>
                        <td class="p-3 font-mono">{{ $m->target_metric }} {!! $m->use_log1p ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">log1p</span>' : '' !!}</td>
                        <td class="p-3 font-semibold">{{ $m->jenis }}</td>
                        <td class="p-3 text-[11px] text-slate-600">{{ $m->params }}</td>
                        <td class="p-3 font-mono text-[11px] text-slate-500">{{ $m->tanggal_latih }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $m->status === 'AKTIF' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $m->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
