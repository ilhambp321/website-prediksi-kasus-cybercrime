@extends('layouts.admin')
@section('title', 'Deduplikasi & Konflik (F-ADM-09)')

@section('content')
<div class="space-y-5"
     x-data="{
         modalOpen: false,
         actionUrl: '',
         idLaporan: '',
         aksi: '',
         openModal(url, idLap, aks) {
             this.actionUrl = url;
             this.idLaporan = idLap;
             this.aksi = aks;
             this.modalOpen = true;
         }
     }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-09</span>
        <h1 class="text-2xl font-bold text-slate-900">Deduplikasi &amp; Resolusi Konflik ID</h1>
        <p class="text-xs text-slate-500">Duplikat penuh otomatis disimpan satu salinan; ID sama dengan isi berbeda wajib diputuskan manual dengan alasan tertulis.</p>
    </div>

    <div class="flex gap-2">
        <a href="{{ route('admin.dedup', ['tab' => 'konflik']) }}"
           class="px-4 py-2 rounded-xl text-xs font-bold {{ $tab === 'konflik' ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
            ID Sama Isi Berbeda ({{ $conflicts->count() }} Sampel dari {{ number_format($fullDupesCount + 104, 0, ',', '.') }} Duplikat)
        </a>
        <a href="{{ route('admin.dedup', ['tab' => 'penuh']) }}"
           class="px-4 py-2 rounded-xl text-xs font-bold {{ $tab === 'penuh' ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
            Duplikat Penuh Identik ({{ number_format($fullDupesCount, 0, ',', '.') }} Baris)
        </a>
    </div>

    @if ($tab === 'penuh')
        <div class="bg-white rounded-2xl border border-slate-200 p-5 text-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-sm text-slate-900">{{ number_format($fullDupesCount, 0, ',', '.') }} Baris Duplikat Penuh (Seluruh 13 Kolom Identik)</h3>
                    <p class="text-slate-500">Sistem mempertahankan 1 salinan unik dan membuang salinan ganda otomatis saat pembersihan.</p>
                </div>
                <form method="POST" action="{{ route('admin.dedup.clean-full') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-900 text-white font-semibold">Konfirmasi Buang Salinan Ganda</button>
                </form>
            </div>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($conflicts as $c)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <span class="font-mono font-bold text-sm text-rose-700">{{ $c->id_laporan }}</span>
                            <span class="ml-2 px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">
                                Kolom Berbeda: {{ implode(', ', $c->kolom_beda ?? []) }}
                            </span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full font-bold {{ $c->status === 'Belum Diputuskan' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $c->status }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ([['title' => 'Versi Baris A (Urutan #1)', 'data' => $c->baris_a], ['title' => 'Versi Baris B (Urutan #2)', 'data' => $c->baris_b]] as $side)
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                                <div class="font-bold text-slate-800 border-b border-slate-200 pb-1 mb-2">{{ $side['title'] }}</div>
                                @foreach ($side['data'] ?? [] as $k => $v)
                                    @php $diff = in_array($k, $c->kolom_beda ?? [], true); @endphp
                                    <div class="flex justify-between px-2 py-1 rounded {{ $diff ? 'bg-amber-100/80 font-bold text-amber-950' : '' }}">
                                        <span class="text-slate-500">{{ $k }}:</span>
                                        <span>{{ $k === 'Kerugian_Rp' ? 'Rp ' . number_format((int)$v, 0, ',', '.') : $v }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    @if ($c->alasan)
                        <div class="p-2.5 rounded-lg bg-emerald-50 text-emerald-800">
                            <strong>Alasan Keputusan:</strong> {{ $c->alasan }}
                        </div>
                    @endif

                    <div class="flex flex-wrap justify-end gap-2">
                        @foreach (['Pilih Baris A', 'Pilih Baris B', 'Gabungkan Baris', 'Buang Keduanya'] as $aks)
                            <button type="button"
                                    @click='openModal("{{ route('admin.dedup.resolve', $c) }}", "{{ $c->id_laporan }}", "{{ $aks }}")'
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-indigo-50 hover:border-indigo-300 font-semibold">
                                {{ $aks }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Wajib Alasan Tertulis &mdash; <span x-text="aksi"></span></h3>
            <p class="text-slate-600">ID Laporan: <strong class="font-mono" x-text="idLaporan"></strong></p>
            <form method="POST" :action="actionUrl" class="space-y-3">
                @csrf
                <input type="hidden" name="aksi" :value="aksi">
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan verifikasi konflik ID..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Keputusan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
