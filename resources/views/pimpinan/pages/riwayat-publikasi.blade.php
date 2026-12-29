@extends('layouts.pimpinan')

@section('title', 'Riwayat Publikasi Prediksi')

@section('content')
<div class="space-y-6">
  <div>
    <div class="flex items-center gap-2">
      <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-14</span>
      <span class="text-xs text-slate-500">Arsip Rilis Hasil Prediksi Resmi (Hanya Status DIPUBLIKASI &amp; DITARIK)</span>
    </div>
    <h1 class="text-xl font-bold text-slate-900 mt-1">Riwayat Publikasi Prediksi</h1>
  </div>

  <div class="space-y-4">
    @forelse($publications as $pub)
      @php
        $isWithdrawn = $pub->status === 'DITARIK';
        $rows = is_array($pub->rows_json) ? $pub->rows_json : [];
      @endphp
      <div class="bg-white rounded-xl border {{ $isWithdrawn ? 'border-rose-200 bg-rose-50/30' : 'border-slate-200' }} p-5 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-mono text-xs font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded">{{ $pub->kode }}</span>
            <span class="font-mono text-xs text-slate-500">{{ $pub->versi }}</span>
            <span class="px-2 py-0.5 text-[11px] font-bold rounded {{ $isWithdrawn ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
              {{ $pub->status }}
            </span>
          </div>
          <span class="text-xs text-slate-500">Dipublikasikan: {{ $pub->waktu }}</span>
        </div>

        <div>
          <h2 class="text-base font-bold text-slate-900">{{ $pub->judul }}</h2>
          <p class="text-xs text-slate-500 mt-0.5">
            Sumber Data: {{ $pub->sumber_data }} &bull; Model Utama: {{ $pub->model_lr }} / {{ $pub->model_rf }} &bull; Horizon: {{ $pub->horizon }}
          </p>
          @php
            $pubSplitId = str_contains((string) $pub->sumber_data, 'SPL-2025-07') || str_contains((string) $pub->versi, '0.9') ? 'SPL-2025-07' : ($activeSplit?->split_id ?? 'SPL-2026-01');
            $pubExp = $allTestedExperiments?->firstWhere('split_id', $pubSplitId);
          @endphp
          <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px]">
            <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-800 font-mono">
              Split: {{ $pubSplitId }} ({{ $pubSplitId === 'SPL-2025-07' ? '70:30, 16 TRAIN / 8 TEST' : (($activeSplit?->split_ratio ?? '70:30') . ', ' . ($activeSplit?->n_train ?? 16) . ' TRAIN / ' . ($activeSplit?->n_test ?? 8) . ' TEST') }})
            </span>
            <span class="px-2 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-800 font-mono">
              TEST sMAPE: {{ $pubExp?->test_smape !== null ? number_format((float) $pubExp->test_smape, 2, ',', '.') . '%' : ($rfExperiment?->test_smape ?? '-') . '%' }}
            </span>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 font-mono">
              Cut-off: {{ $pubSplitId === 'SPL-2025-07' ? '31 Okt 2024' : ($activeSplit?->cut_off_date?->format('d M Y') ?? '30 Apr 2025') }}
            </span>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
          <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
            <p class="font-semibold text-slate-800 mb-1">Ringkasan Temuan</p>
            <p class="text-slate-600 leading-relaxed">{{ $pub->ringkasan_temuan }}</p>
          </div>
          <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
            <p class="font-semibold text-slate-800 mb-1">Catatan Keterbatasan</p>
            <p class="text-slate-600 leading-relaxed">{{ $pub->keterbatasan }}</p>
          </div>
        </div>

        @if($isWithdrawn && $pub->alasan_tarik)
          <div class="bg-rose-100/70 border border-rose-300 rounded-lg p-3 text-xs text-rose-900">
            <span class="font-bold">Alasan Penarikan Publikasi:</span> {{ $pub->alasan_tarik }}
          </div>
        @endif

        @if(count($rows) > 0)
          <div class="text-xs text-slate-500">
            Memuat {{ count($rows) }} baris proyeksi periode.
            @if(!$isWithdrawn)
              <a href="{{ route('pimpinan.prediksi', ['pub' => $pub->kode]) }}" class="text-blue-700 font-semibold hover:underline ml-1">Buka di Halaman Prediksi &rarr;</a>
            @endif
          </div>
        @endif
      </div>
    @empty
      <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
        Belum ada riwayat publikasi prediksi dari Tim Analis.
      </div>
    @endforelse
  </div>
</div>
@endsection
