@extends('layouts.pimpinan')

@section('title', 'Peringatan & Eskalasi')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-11</span>
        <span class="text-xs text-slate-500">Pemantauan Anomali Lonjakan &amp; Perubahan Status Publikasi</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Peringatan &amp; Eskalasi Dini</h1>
    </div>

    <div class="flex items-center gap-2">
      @foreach(['Semua', 'Kritis', 'Waspada', 'Info'] as $level)
        <a href="{{ route('pimpinan.peringatan', ['tingkat' => $level]) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $tingkat === $level ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
          {{ $level }}
        </a>
      @endforeach
    </div>
  </div>

  {{-- Indikator Otomatis Kualitas Split, Sumber & Model (FT-P-11 Revisi Terpadu Table B) --}}
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
    <div class="p-3.5 rounded-xl border {{ ($splitValid ?? true) ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
      <div class="font-bold">Status Split &amp; Sumber</div>
      <div class="mt-1">{{ $activeSplit?->split_id ?? 'SPL-2026-01' }}: <strong>{{ $activeSplit?->status ?? 'VALID' }}</strong></div>
      <div class="text-[11px] opacity-80">Sumber {{ $activeDataset?->versi }} ({{ $activeDataset?->status }})</div>
    </div>
    <div class="p-3.5 rounded-xl border {{ ($testSize ?? 8) >= 8 ? 'bg-blue-50 border-blue-200 text-blue-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
      <div class="font-bold">Ukuran Sampel TEST</div>
      <div class="mt-1"><strong>{{ $testSize ?? 8 }} observasi TEST</strong> ({{ $activeSplit?->split_ratio ?? '70:30' }})</div>
      <div class="text-[11px] opacity-80">{{ ($testSize ?? 8) <= 8 ? 'Sampel uji terbatas; tafsirkan bersama CI 95%' : 'Memadai' }}</div>
    </div>
    <div class="p-3.5 rounded-xl border {{ ($rfExperiment?->overfitting_level === 'Rendah') ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
      <div class="font-bold">Generalisasi TRAIN vs TEST</div>
      <div class="mt-1">Gap sMAPE: <strong>{{ $rfExperiment?->gap_smape ?? '-' }}</strong> ({{ $rfExperiment?->overfitting_level ?? 'Rendah' }})</div>
      <div class="text-[11px] opacity-80">TEST sMAPE RF {{ $rfExperiment?->test_smape ?? '-' }}%</div>
    </div>
    <div class="p-3.5 rounded-xl border {{ ($untestedCount ?? 0) > 0 ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-slate-50 border-slate-200 text-slate-800' }}">
      <div class="font-bold">Model Baru Belum Diuji TEST</div>
      <div class="mt-1"><strong>{{ $untestedCount ?? 0 }} eksperimen</strong> (status TRAINED)</div>
      <div class="text-[11px] opacity-80">Belum diuji pada data testing (tidak tampil di dashboard)</div>
    </div>
  </div>

  <div class="space-y-3">
    @forelse($alerts as $notif)
      @php
        $badge = match($notif->jenis) {
          'Kritis' => 'bg-rose-100 text-rose-800 border-rose-200',
          'Waspada' => 'bg-amber-100 text-amber-800 border-amber-200',
          default => 'bg-blue-100 text-blue-800 border-blue-200',
        };
      @endphp
      <div class="bg-white rounded-xl border {{ $notif->dibaca ? 'border-slate-200 opacity-85' : 'border-blue-300 shadow-sm' }} p-4 flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1.5 flex-1 min-w-[260px]">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="px-2 py-0.5 text-[11px] font-semibold rounded border {{ $badge }}">{{ $notif->jenis }}</span>
            <span class="text-xs text-slate-400">{{ $notif->waktu }}</span>
            @if(!$notif->dibaca)
              <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-600 text-white rounded-full">BARU</span>
            @endif
          </div>
          <h2 class="text-sm font-bold text-slate-900">{{ $notif->judul }}</h2>
          <p class="text-xs text-slate-600 leading-relaxed">{{ $notif->isi }}</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          @if(!$notif->dibaca)
            <form method="POST" action="{{ route('pimpinan.peringatan.read', $notif) }}">
              @csrf
              <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-xs font-semibold text-slate-700">
                Tandai Dibaca
              </button>
            </form>
          @endif
          <a href="{{ route('pimpinan.catatan', ['konteks' => $notif->judul]) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
            Tindak Lanjuti
          </a>
        </div>
      </div>
    @empty
      <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
        Tidak ada peringatan untuk kategori "{{ $tingkat }}".
      </div>
    @endforelse
  </div>
</div>
@endsection
