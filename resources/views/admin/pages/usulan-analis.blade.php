@extends('layouts.admin')
@section('title', 'Usulan Perubahan Analis (F-ADM-27)')

@section('content')
<div class="space-y-5"
     x-data="{
         modalOpen: false,
         actionUrl: '',
         statusChoice: '',
         openDecide(url, st) {
             this.actionUrl = url;
             this.statusChoice = st;
             this.modalOpen = true;
         }
     }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Master Data &bull; F-ADM-27</span>
        <h1 class="text-2xl font-bold text-slate-900">Antrean Usulan Perubahan dari Analis</h1>
        <p class="text-xs text-slate-500">Analis tidak dapat mengubah master data secara langsung dan hanya mengajukan usulan untuk ditinjau Admin.</p>
    </div>

    <div class="space-y-4">
        @foreach ($proposals as $prp)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900 text-sm">Usulan Atribut: <span class="font-mono text-indigo-700">{{ $prp->atribut }}</span></span>
                        <div class="text-slate-500">Pengusul: <strong>{{ $prp->pengusul }}</strong> &bull; Waktu: {{ $prp->waktu_usulan?->format('d M Y, H:i') }} WIB</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full font-bold {{ $prp->status === 'Diterima' ? 'bg-emerald-100 text-emerald-800' : ($prp->status === 'Ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $prp->status }}
                    </span>
                </div>
                <div class="grid sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div><span class="text-slate-400 block">Nilai Lama</span><strong>{{ $prp->nilai_lama }}</strong></div>
                    <div><span class="text-slate-400 block">Nilai yang Diusulkan</span><strong class="text-emerald-700">{{ $prp->nilai_usulan }}</strong></div>
                </div>
                <div><strong>Alasan Analis:</strong> {{ $prp->alasan }}</div>
                <div class="text-slate-500"><strong>Contoh ID Laporan:</strong> <span class="font-mono">{{ $prp->contoh_data }}</span></div>
                @if ($prp->catatan_admin)
                    <div class="p-2.5 rounded-lg bg-indigo-50 text-indigo-900"><strong>Catatan Keputusan Admin:</strong> {{ $prp->catatan_admin }}</div>
                @endif
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click='openDecide("{{ route('admin.usulan-analis.decide', $prp) }}", "Diterima")' class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold">Terima Usulan</button>
                    <button type="button" @click='openDecide("{{ route('admin.usulan-analis.decide', $prp) }}", "Perlu Revisi")' class="px-3.5 py-1.5 rounded-lg bg-amber-500 text-white font-semibold">Minta Revisi</button>
                    <button type="button" @click='openDecide("{{ route('admin.usulan-analis.decide', $prp) }}", "Ditolak")' class="px-3.5 py-1.5 rounded-lg bg-rose-600 text-white font-semibold">Tolak Usulan</button>
                </div>
            </div>
        @endforeach
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Catatan Keputusan untuk Analis (<span x-text="statusChoice"></span>)</h3>
            <form method="POST" :action="actionUrl" class="space-y-3">
                @csrf
                <input type="hidden" name="status" :value="statusChoice">
                <textarea name="catatan_admin" rows="3" required placeholder="Tuliskan catatan umpan balik yang akan ditampilkan kepada Analis..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Kirim Keputusan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
