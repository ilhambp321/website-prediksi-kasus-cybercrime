@extends('layouts.pimpinan')

@section('title', 'Catatan & Arahan ke Analis')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-13</span>
        <span class="text-xs text-slate-500">Saluran Instruksi Resmi Eksekutif kepada Tim Analis</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Catatan &amp; Arahan ke Analis</h1>
    </div>

    <div class="flex items-center gap-2">
      @foreach(['Semua', 'Baru', 'Diproses', 'Selesai'] as $st)
        <a href="{{ route('pimpinan.catatan', ['status' => $st]) }}"
           class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition {{ $statusFilter === $st ? 'bg-blue-700 text-white border-blue-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
          {{ $st }}
        </a>
      @endforeach
    </div>
  </div>

  <!-- Batas Kewenangan Arahan Pimpinan -->
  <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-950">
    <strong>Batas Akses FT-P-13:</strong> Pimpinan dapat meminta penjelasan metrik TEST, evaluasi ulang split/model, atau pendalaman segmen wilayah/kategori. Catatan ini <strong>tidak mengubah artefak split, dataset, maupun konfigurasi eksperimen</strong> secara otomatis; Tim Analis membalas dan menindaklanjuti sesuai alur kerja resmi.
  </div>

  <!-- Form Kirim Arahan Baru -->
  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Kirim Catatan / Permintaan Analisis Baru</h2>
    <form method="POST" action="{{ route('pimpinan.catatan.store') }}" class="space-y-4">
      @csrf
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Objek / Topik Konteks</label>
          <input type="text" name="objek" required value="{{ old('objek', $prefill) }}" placeholder="Misal: Lonjakan Penipuan Online Q1"
                 class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Permintaan</label>
          <select name="jenis_permintaan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800 bg-white">
            <option value="Penjelasan Metrik TEST & Keterbatasan">Penjelasan Metrik TEST &amp; Keterbatasan Model</option>
            <option value="Evaluasi Ulang Split / Rasio TRAIN:TEST">Evaluasi Ulang Split / Rasio TRAIN:TEST</option>
            <option value="Pendalaman Tren Wilayah">Pendalaman Tren Wilayah</option>
            <option value="Evaluasi Ulang Model Prediksi">Evaluasi Ulang Model Prediksi</option>
            <option value="Klarifikasi Lonjakan Kasus">Klarifikasi Lonjakan Kasus</option>
            <option value="Permintaan Analisis Segmen Kategori">Permintaan Analisis Segmen Kategori</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Tingkat Prioritas</label>
          <select name="prioritas" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800 bg-white">
            <option value="Tinggi">Tinggi</option>
            <option value="Sedang" selected>Sedang</option>
            <option value="Rendah">Rendah</option>
          </select>
        </div>
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Isi Arahan / Pertanyaan Eksekutif</label>
        <textarea name="isi" rows="3" required placeholder="Tuliskan fokus analisis, wilayah, atau tindak lanjut yang diminta dari Tim Analis..."
                  class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800">{{ old('isi') }}</textarea>
      </div>

      <div class="flex justify-end">
        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold transition">
          Kirim Arahan ke Analis
        </button>
      </div>
    </form>
  </div>

  <!-- Daftar Arahan -->
  <div class="space-y-3">
    @forelse($directives as $dir)
      <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-mono text-xs font-bold text-slate-700">{{ $dir->kode }}</span>
            <span class="px-2 py-0.5 text-[11px] font-semibold rounded {{ $dir->prioritas === 'Tinggi' ? 'bg-rose-100 text-rose-800' : ($dir->prioritas === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
              Prioritas {{ $dir->prioritas }}
            </span>
            <span class="px-2 py-0.5 text-[11px] font-semibold rounded {{ $dir->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($dir->status === 'Diproses' ? 'bg-blue-100 text-blue-800' : 'bg-indigo-100 text-indigo-800') }}">
              {{ $dir->status }}
            </span>
          </div>
          <span class="text-xs text-slate-400">{{ $dir->pengirim }} &bull; {{ $dir->waktu }}</span>
        </div>

        <h3 class="text-sm font-bold text-slate-900">{{ $dir->objek }}</h3>
        <p class="text-xs text-slate-700 leading-relaxed">{{ $dir->isi }}</p>

        @if($dir->balasan)
          <div class="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs text-emerald-900">
            <span class="font-bold">Tanggapan Analis:</span> {{ $dir->balasan }}
          </div>
        @endif
      </div>
    @empty
      <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
        Belum ada catatan atau arahan pada status "{{ $statusFilter }}".
      </div>
    @endforelse
  </div>
</div>
@endsection
