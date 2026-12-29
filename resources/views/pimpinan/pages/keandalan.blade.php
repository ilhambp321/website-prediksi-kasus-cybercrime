@extends('layouts.pimpinan')

@section('title', 'Keandalan & Evaluasi Model')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-10</span>
        <span class="text-xs text-slate-500">Transparansi Metrik Akurasi Model Prediksi (Read-Only Eksekutif)</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Keandalan &amp; Evaluasi Model Prediksi</h1>
    </div>

    <a href="{{ route('pimpinan.catatan', ['konteks' => 'Keandalan Model (FT-P-10)']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
      Kirim Arahan Evaluasi ke Analis
    </a>
  </div>

  @if($activeModel)
    <div class="bg-gradient-to-r from-slate-900 to-blue-950 text-white rounded-xl p-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
          <span class="px-2 py-0.5 text-[11px] font-mono bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 rounded font-semibold">MODEL AKTIF PRODUKSI</span>
          <h2 class="text-lg font-bold mt-1">{{ $activeModel->jenis }} ({{ $activeModel->kode }} &bull; {{ $activeModel->versi }})</h2>
          <p class="text-xs text-slate-300">Sumber Data Latih: {{ $activeModel->dataset_sumber }} &bull; Tanggal Latih: {{ $activeModel->tanggal_latih }}</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ \App\Support\ArtifactStatus::normalizeLamp($activeModel->lampu) === 'HIJAU' ? 'bg-emerald-500 text-white' : (\App\Support\ArtifactStatus::normalizeLamp($activeModel->lampu) === 'KUNING' ? 'bg-amber-400 text-slate-900' : 'bg-rose-500 text-white') }}">
          Indikator TEST: {{ \App\Support\ArtifactStatus::normalizeLamp($activeModel->lampu) }}
        </span>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white/10 rounded-lg p-3">
          <p class="text-[11px] text-slate-300">sMAPE</p>
          <p class="text-lg font-bold font-mono">{{ number_format((float) $activeModel->smape, 2, ',', '.') }}%</p>
        </div>
        <div class="bg-white/10 rounded-lg p-3">
          <p class="text-[11px] text-slate-300">RMSE</p>
          <p class="text-lg font-bold font-mono">{{ number_format((float) $activeModel->rmse, 2, ',', '.') }}</p>
        </div>
        <div class="bg-white/10 rounded-lg p-3">
          <p class="text-[11px] text-slate-300">MAE</p>
          <p class="text-lg font-bold font-mono">{{ number_format((float) $activeModel->mae, 2, ',', '.') }}</p>
        </div>
        <div class="bg-white/10 rounded-lg p-3">
          <p class="text-[11px] text-slate-300">Koefisien R&sup2;</p>
          <p class="text-lg font-bold font-mono">{{ number_format((float) $activeModel->r2, 3, ',', '.') }}</p>
        </div>
        <div class="bg-white/10 rounded-lg p-3">
          <p class="text-[11px] text-slate-300">Tracking Signal Bias</p>
          <p class="text-lg font-bold font-mono">{{ $activeModel->bias }}</p>
        </div>
      </div>
    </div>
  @endif

  <!-- Ringkasan Split TRAIN/TEST, Gap Overfitting & Penjelasan Non-Teknis -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm space-y-2">
      <div class="flex items-center justify-between">
        <strong class="text-slate-900">Ringkasan Kualitas Data &amp; Split TRAIN/TEST</strong>
        <a href="{{ route('pimpinan.ringkasan-split') }}" class="text-blue-700 font-bold hover:underline">Detail Split &rarr;</a>
      </div>
      <div class="grid grid-cols-2 gap-2 text-[11px]">
        <div class="p-2 rounded bg-slate-50 border border-slate-200">Manifest: <strong class="font-mono">{{ $activeSplit?->split_id ?? 'SPL-2026-01' }} ({{ $activeSplit?->split_ratio ?? '70:30' }})</strong></div>
        <div class="p-2 rounded bg-slate-50 border border-slate-200">Observasi: <strong>{{ $activeSplit?->n_train ?? 16 }} TRAIN / {{ $activeSplit?->n_test ?? 8 }} TEST</strong></div>
        <div class="p-2 rounded bg-slate-50 border border-slate-200">Evaluasi RF: <strong>Gap {{ $rfExperiment?->gap_smape ?? '-' }} ({{ $rfExperiment?->overfitting_level ?? '-' }})</strong></div>
        <div class="p-2 rounded bg-slate-50 border border-slate-200">Tanggal Evaluasi: <strong>{{ $rfExperiment?->waktu_eksperimen ?? '-' }}</strong></div>
      </div>
    </div>
    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 text-blue-900 space-y-1">
      <p class="font-bold">Gerbang Baseline Naive &amp; Panduan Eksekutif:</p>
      <p><strong>Gerbang Baseline Naive:</strong> Model ML yang sMAPE-nya kalah dari Baseline Naive (atau memiliki R&sup2; negatif) otomatis diblokir dari lampu <strong>HIJAU</strong>. <strong>Keterbatasan:</strong> {{ $rfExperiment?->keterbatasan ?? 'Metrik TEST mengukur kinerja historis Data Simulasi dan bukan jaminan masa depan.' }}</p>
      <a href="{{ route('pimpinan.hasil-pengujian') }}" class="inline-block font-bold text-blue-700 hover:underline pt-1">Lihat Tabel Residual &amp; Grafik Uji TEST (FT-P-17) &rarr;</a>
    </div>
  </div>

  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Riwayat &amp; Perbandingan Model Analis</h2>
    <table class="w-full text-xs text-left">
      <thead class="bg-slate-50 text-slate-600 border-y border-slate-200">
        <tr>
          <th class="py-2.5 px-3 font-semibold">Kode</th>
          <th class="py-2.5 px-3 font-semibold">Algoritma</th>
          <th class="py-2.5 px-3 font-semibold">Versi</th>
          <th class="py-2.5 px-3 font-semibold">Status</th>
          <th class="py-2.5 px-3 font-semibold text-right">sMAPE (%)</th>
          <th class="py-2.5 px-3 font-semibold text-right">RMSE</th>
          <th class="py-2.5 px-3 font-semibold text-right">MAE</th>
          <th class="py-2.5 px-3 font-semibold text-right">R&sup2;</th>
          <th class="py-2.5 px-3 font-semibold text-center">Lampu</th>
          <th class="py-2.5 px-3 font-semibold">Tanggal Latih</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @forelse($models as $m)
          <tr class="hover:bg-slate-50">
            <td class="py-2.5 px-3 font-mono font-semibold text-slate-800">{{ $m->kode }}</td>
            <td class="py-2.5 px-3 font-medium text-slate-800">{{ $m->jenis }}</td>
            <td class="py-2.5 px-3 font-mono">{{ $m->versi }}</td>
            <td class="py-2.5 px-3">
              @php
                $isAct = \App\Support\ArtifactStatus::isModelActive($m->status);
                $mExp = ($expsByModel ?? collect())->get($m->id);
                $nLamp = \App\Support\ArtifactStatus::normalizeLamp($m->lampu, $m->smape !== null ? (float) $m->smape : null, $m->r2 !== null ? (float) $m->r2 : null, $mExp?->beats_baseline);
              @endphp
              <span class="px-2 py-0.5 rounded font-semibold {{ $isAct ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">{{ \App\Support\ArtifactStatus::normalizeModelStatus($m->status) }}</span>
            </td>
            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $m->smape, 2, ',', '.') }}%</td>
            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $m->rmse, 2, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-right font-mono">{{ number_format((float) $m->mae, 2, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-right font-mono {{ (float) $m->r2 < 0 ? 'text-rose-700 font-bold' : '' }}">{{ number_format((float) $m->r2, 3, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-center">
              <span class="px-2 py-0.5 rounded font-bold {{ \App\Support\ArtifactStatus::lampBadgeClass($nLamp) }}">{{ $nLamp }}</span>
            </td>
            <td class="py-2.5 px-3 text-slate-500">{{ $m->tanggal_latih }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="10" class="py-6 text-center text-slate-400">Belum ada model prediksi terdaftar.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
