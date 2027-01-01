@extends('layouts.analis')
@section('title', 'Jalankan Prediksi (1–10 Tahun)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Eksekusi Proyeksi &bull; 2026–2035</span>
        <h1 class="text-2xl font-bold text-slate-900">Jalankan Prediksi (Dataset V1, V2, V3 &bull; Kasus &amp; Kerugian)</h1>
        <p class="text-xs text-slate-500">Pilih dataset terpisah beserta versi berkas CSV yang telah diunggah oleh Admin untuk membentuk proyeksi Minggu 1–4 (Januari–Desember) hingga 5–10 tahun ke depan (2026–2035) pada target <code>Total_Kasus</code> dan <code>Jumlah_Kerugian_Rp</code>.</p>
    </div>

    <form method="POST" action="{{ route('analis.jalankan-prediksi.run') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Pilih Dataset (Terpisah) dari Unggahan Admin --}}
            <div class="lg:col-span-7 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <label class="block font-bold text-slate-800 text-sm">Pilih Dataset (Terpisah) — Hasil Upload Admin</label>
                        <p class="text-[11px] text-slate-500">Centang sudut pandang dataset yang dijalankan dan pilih versi unggahan Admin untuk masing-masing dataset.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">Dimodelkan Terpisah</span>
                </div>

                <div class="space-y-3">
                    @foreach ($datasetSpecs as $code => $spec)
                        @php
                            $versions = $uploadedDatasetsByCode[$code] ?? [];
                            $oldDatasets = old('datasets');
                            $isChecked = is_array($oldDatasets)
                                ? in_array($code, $oldDatasets, true)
                                : !empty($versions);
                            $initialVersionId = old("dataset_versions.{$code}", $defaultVersionIds[$code] ?? '');
                        @endphp
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/80 space-y-2.5 transition"
                             x-data="{
                                 enabled: {{ $isChecked && !empty($versions) ? 'true' : 'false' }},
                                 versions: {{ json_encode($versions) }},
                                 selectedId: '{{ $initialVersionId }}',
                                 get current() {
                                     return this.versions.find(v => String(v.id) === String(this.selectedId)) || this.versions[0] || null;
                                 }
                             }"
                             :class="enabled ? 'border-indigo-300 bg-indigo-50/20' : 'opacity-80'">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox"
                                           name="datasets[]"
                                           value="{{ $code }}"
                                           x-model="enabled"
                                           @disabled(empty($versions))
                                           class="w-4 h-4 accent-indigo-600 rounded">
                                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">{{ $code }}</span>
                                    <span class="font-bold text-slate-900">{{ implode(' × ', $spec['dims']) }}</span>
                                </label>
                                <span class="text-[11px] font-semibold {{ !empty($versions) ? 'text-emerald-700' : 'text-rose-600' }}">
                                    {{ !empty($versions) ? count($versions) . ' versi diunggah Admin' : 'Belum ada unggahan Admin' }}
                                </span>
                            </div>

                            @if (!empty($versions))
                                <div class="space-y-2">
                                    <select name="dataset_versions[{{ $code }}]"
                                            x-model="selectedId"
                                            :disabled="!enabled"
                                            class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white font-semibold text-slate-800 disabled:bg-slate-100 disabled:text-slate-400">
                                        @foreach ($versions as $v)
                                            <option value="{{ $v['id'] }}">
                                                [{{ $v['status'] }}] {{ $v['versi'] }} — {{ $v['train_filename'] }} + {{ $v['test_filename'] }} ({{ number_format($v['train_rows'], 0, ',', '.') }} / {{ number_format($v['test_rows'], 0, ',', '.') }} baris)
                                            </option>
                                        @endforeach
                                    </select>

                                    <template x-if="current">
                                        <div class="p-2.5 rounded-lg bg-white border border-slate-200 text-[11px] text-slate-600 grid sm:grid-cols-2 gap-x-4 gap-y-1">
                                            <div class="truncate">
                                                <span class="text-slate-400">Train (70%):</span>
                                                <code class="text-slate-800" x-text="current.train_filename"></code>
                                                (<strong x-text="current.train_rows.toLocaleString('id-ID')"></strong> baris)
                                            </div>
                                            <div class="truncate">
                                                <span class="text-slate-400">Test (30%):</span>
                                                <code class="text-slate-800" x-text="current.test_filename"></code>
                                                (<strong x-text="current.test_rows.toLocaleString('id-ID')"></strong> baris)
                                            </div>
                                            <div>
                                                <span class="text-slate-400">Diunggah Admin:</span>
                                                <strong class="text-slate-800" x-text="current.pengunggah"></strong>
                                                &bull; <span x-text="current.waktu_unggah"></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span>Overlap: <strong class="text-emerald-700" x-text="current.overlap_count"></strong></span>
                                                <span>&bull;</span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold"
                                                      :class="current.aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'"
                                                      x-text="current.status"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            @else
                                <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-800">
                                    Admin belum mengunggah pasangan CSV untuk {{ $code }}. Silakan minta Admin mengunggah di menu <em>Unggah &amp; Versi Dataset</em>.
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Konfigurasi Split, Horizon, & Eksekusi --}}
            <div class="lg:col-span-5 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">Mode Pembagian Train/Test</label>
                        <select name="split_mode" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                            <option value="csv" @selected(old('split_mode', 'csv') === 'csv')>Split CSV Bawaan 70:30</option>
                            <option value="chronological" @selected(old('split_mode') === 'chronological')>Split Kronologis 70:30</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-800 mb-1">Horizon Proyeksi</label>
                        <select name="end_year" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                            <option value="2035" @selected((string) old('end_year', '2035') === '2035')>10 Tahun (2026–2035) — Skenario Jangka Panjang</option>
                            <option value="2030" @selected((string) old('end_year') === '2030')>5 Tahun (2026–2030) — Skenario Menengah</option>
                            <option value="2026" @selected((string) old('end_year') === '2026')>1 Tahun (2026) — Jangka Pendek</option>
                        </select>
                    </div>
                </div>

                <div class="flex-1 flex flex-col justify-between p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="space-y-2">
                        <div class="font-bold text-slate-900">Target &amp; Publikasi</div>
                        <p class="text-[11px] text-slate-600 leading-relaxed">Target aktif: <strong>Total_Kasus</strong> &amp; <strong>Jumlah_Kerugian_Rp</strong> (dengan <code>log1p</code>). Algoritma: Linear Regression (min 0) &amp; Random Forest.</p>
                        <label class="flex items-center gap-2 font-semibold text-indigo-800 cursor-pointer pt-1">
                            <input type="checkbox" name="publish_immediately" value="1" @checked(old('publish_immediately')) class="w-4 h-4 accent-indigo-600">
                            <span>Langsung Publikasikan ke Pimpinan</span>
                        </label>
                    </div>
                    <button type="submit" class="w-full mt-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                        Jalankan Prediksi Sekarang
                    </button>
                </div>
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
            @if (!empty($selectedBatch->dataset_versi))
                <div class="text-[11px] text-slate-600">
                    <strong>Dataset Dipakai:</strong> <span class="font-mono text-indigo-700">{{ $selectedBatch->dataset_versi }}</span>
                </div>
            @endif
            <p class="text-slate-600">{{ $selectedBatch->ringkasan_temuan }}</p>
            <p class="text-[11px] text-amber-800 bg-amber-50 p-2.5 rounded-lg border border-amber-200"><strong>Keterbatasan:</strong> {{ $selectedBatch->keterbatasan }}</p>
        </div>
    @endif
</div>
@endsection
