@extends('layouts.pimpinan')

@section('title', 'Tampilan Tersimpan (Bookmark)')

@section('content')
<div class="space-y-6">
  <div>
    <div class="flex items-center gap-2">
      <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-15</span>
      <span class="text-xs text-slate-500">Simpan &amp; Terapkan Cepat Kombinasi Filter Pemantauan Favorit Pimpinan</span>
    </div>
    <h1 class="text-xl font-bold text-slate-900 mt-1">Tampilan Tersimpan (Bookmark Analisis)</h1>
  </div>

  <!-- Form Simpan Bookmark Baru -->
  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Tambah Bookmark Tampilan Baru</h2>
    <form method="POST" action="{{ route('pimpinan.favorit.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
      @csrf
      <div class="md:col-span-2">
        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tampilan / Bookmark</label>
        <input type="text" name="nama" required placeholder="Misal: Pantauan Phishing Jawa Barat"
               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800">
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Halaman Tujuan</label>
        <select name="halaman" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs text-slate-800 bg-white">
          <option value="dashboard">Dashboard Eksekutif (FT-P-01)</option>
          <option value="ringkasan-prediksi">Ringkasan Prediksi Resmi (5.2)</option>
          <option value="prediksi-mingguan">Prediksi Mingguan (5.3)</option>
          <option value="prediksi-bulanan">Prediksi Bulanan (5.4)</option>
          <option value="prediksi-tahunan">Prediksi Tahunan (5.5)</option>
          <option value="prediksi">Prediksi &amp; Tren Kasus (FT-P-02)</option>
          <option value="historis">Analisis Historis &amp; Musiman (FT-P-03)</option>
          <option value="ringkasan-split">Ringkasan Split TRAIN/TEST (FT-P-16)</option>
          <option value="hasil-pengujian">Hasil Pengujian &amp; Metrik TEST (FT-P-17)</option>
          <option value="riwayat-kinerja">Riwayat &amp; Perbandingan Kinerja (FT-P-18)</option>
          <option value="wilayah">Sebaran Wilayah (FT-P-05)</option>
          <option value="jenis-kejahatan">Analisis Jenis Kejahatan (FT-P-04)</option>
        </select>
      </div>
      <div>
        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold transition">
          Simpan Bookmark
        </button>
      </div>
    </form>
  </div>

  <!-- Daftar Bookmark -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($favorites as $fav)
      <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between gap-2">
            <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-50 text-blue-700 rounded font-semibold">{{ $fav->kode }}</span>
            <span class="text-[11px] text-slate-400">{{ $fav->dibuat }}</span>
          </div>
          <h3 class="text-sm font-bold text-slate-900 mt-2">{{ $fav->nama }}</h3>
          <p class="text-xs text-slate-500 mt-0.5">Halaman: {{ $fav->halaman_label }}</p>
          @if(!empty($fav->filter_json))
            <div class="flex flex-wrap gap-1.5 mt-2">
              @foreach($fav->filter_json as $fk => $fv)
                <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[11px]">{{ $fk }}: <strong>{{ $fv }}</strong></span>
              @endforeach
            </div>
          @endif
        </div>

        <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
          @php $favRoute = \Illuminate\Support\Facades\Route::has('pimpinan.' . $fav->halaman) ? 'pimpinan.' . $fav->halaman : 'pimpinan.dashboard'; @endphp
          <a href="{{ route($favRoute, $fav->filter_json ?? []) }}"
             class="px-3 py-1.5 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold transition">
            Terapkan Tampilan
          </a>
          <form method="POST" action="{{ route('pimpinan.favorit.destroy', $fav) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold transition">
              Hapus
            </button>
          </form>
        </div>
      </div>
    @empty
      <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
        Belum ada bookmark tampilan tersimpan.
      </div>
    @endforelse
  </div>
</div>
@endsection
