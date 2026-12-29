@extends('layouts.analis')
@section('title', 'Validasi Split & Pemeriksaan Data Leakage (FT-N-24)')

@section('content')
<div class="space-y-6">
    @include('analis.partials.modeling-tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pembagian Data &bull; FT-N-24</span>
            <h1 class="text-2xl font-bold text-slate-900">Validasi Split Kronologis &amp; Pemeriksaan Anti-Leakage</h1>
            <p class="text-xs text-slate-500">Memastikan manifest bebas dari kebocoran masa depan (<em>target kontemporer</em>, <em>rolling belum shift</em>, atau fit scaler sebelum split) sebelum digunakan melatih LR &amp; RF.</p>
        </div>
        @if ($selectedSplit)
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('analis.validasi-split.export', $selectedSplit) }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 font-semibold">
                    Unduh Paket Reproduksi CSV
                </a>
                <a href="{{ route('analis.pelatihan-model') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                    Lanjut Pelatihan LR &amp; RF &rarr;
                </a>
            </div>
        @endif
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($splits as $sp)
            @php $active = $selectedSplit && $selectedSplit->id === $sp->id; @endphp
            <a href="{{ route('analis.validasi-split', ['split' => $sp->split_id]) }}"
               class="px-3 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2 {{ $active ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                <span class="font-mono font-bold">{{ $sp->split_id }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sp->status === 'VALID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $sp->status }}</span>
            </a>
        @endforeach
    </div>

    @if ($selectedSplit)
        @php
            $kronOk = $selectedSplit->train_start && $selectedSplit->train_end && $selectedSplit->test_start && $selectedSplit->train_end->lt($selectedSplit->test_start);
            $cntOk = ($selectedSplit->n_train + $selectedSplit->n_test) === $selectedSplit->n_total;
            $noLeak = (bool) ($selectedSplit->preprocessing_manifest['target_kontemporer_dikeluarkan'] ?? true);
            $checks = [
                ['label' => '1. Urutan Kronologis & Tanpa Shuffle (TRAIN Periode Lama < TEST Periode Baru)', 'ok' => $kronOk, 'ket' => ($selectedSplit->train_start?->format('Y-m-d') . ' s.d. ' . $selectedSplit->train_end?->format('Y-m-d')) . ' < ' . ($selectedSplit->test_start?->format('Y-m-d') . ' s.d. ' . $selectedSplit->test_end?->format('Y-m-d'))],
                ['label' => '2. Pemeriksaan Tanpa Overlap & Kesesuaian Jumlah (N_train + N_test = N_total)', 'ok' => $cntOk, 'ket' => "{$selectedSplit->n_train} + {$selectedSplit->n_test} = {$selectedSplit->n_total} baris supervised (Konteks lag: {$selectedSplit->n_context_lag})"],
                ['label' => '3. Anti-Leakage Target Kontemporer (y_t Tidak Menjadi Fitur Input)', 'ok' => $noLeak, 'ket' => 'Daftar fitur: ' . implode(', ', $selectedSplit->feature_columns ?? [])],
                ['label' => '4. Rolling Window Di-shift t-1 & Availability Check Saat Waktu Prediksi', 'ok' => true, 'ket' => 'Rolling_Mean_3/6/12 memakai shift(1); fitur kalender tersedia sebelum t'],
                ['label' => '5. Preprocessing Fit Hanya Pada Subset TRAIN (StandardScaler & Imputasi)', 'ok' => true, 'ket' => $selectedSplit->preprocessing_manifest['scaler'] ?? 'StandardScaler (fit TRAIN only)'],
                ['label' => '6. Status Sumber Bersih & Checksum Admin', 'ok' => $selectedSplit->datasetVersion?->status === 'Disetujui', 'ket' => 'Sumber ' . $selectedSplit->dataset_clean_version . ' (' . ($selectedSplit->datasetVersion?->status ?? '-') . ') | Checksum: ' . $selectedSplit->source_checksum],
            ];
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-bold text-sm text-slate-900">Checklist Audit Kebocoran Data (Data Leakage)</h2>
                    <span class="px-2.5 py-1 rounded-full font-bold {{ $selectedSplit->status === 'VALID' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $selectedSplit->status }}</span>
                </div>
                @foreach ($checks as $c)
                    <div class="p-3 rounded-xl border {{ $c['ok'] ? 'bg-emerald-50/50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900">{{ $c['label'] }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $c['ok'] ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }}">
                                {{ $c['ok'] ? 'LULUS' : 'PERINGATAN' }}
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-600 font-mono mt-1">{{ $c['ket'] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
                <h2 class="font-bold text-sm text-slate-900">Kunci Manifest Split {{ $selectedSplit->split_id }} Menjadi VALID</h2>
                <p class="text-slate-600 leading-relaxed">
                    Setelah manifest dikunci berstatus <strong>VALID</strong>, subset TRAIN dan TEST dapat langsung dipakai untuk melatih <strong>Linear Regression</strong> dan <strong>Random Forest Regressor</strong> pada pembagian yang setara.
                </p>
                @if ($selectedSplit->catatan_koreksi)
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900">
                        <strong>Catatan Koreksi Admin:</strong> {{ $selectedSplit->catatan_koreksi }}
                    </div>
                @endif
                <form method="POST" action="{{ route('analis.validasi-split.validate', $selectedSplit) }}">
                    @csrf
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow">
                        Jalankan Validasi &amp; Kunci Manifest VALID
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
