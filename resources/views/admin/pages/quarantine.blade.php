@extends('layouts.admin')
@section('title', 'Antrean Karantina (F-ADM-12)')

@section('content')
<div class="space-y-5"
     x-data="{
         selected: [],
         allIds: @json($items->pluck('id')->values()),
         modalOpen: false,
         modalAction: '',
         targetIds: [],
         toggleAll(checked) {
             this.selected = checked ? [...this.allIds] : [];
         },
         openAction(ids, action) {
             this.targetIds = ids;
             this.modalAction = action;
             this.modalOpen = true;
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-12</span>
            <h1 class="text-2xl font-bold text-slate-900">Antrean Karantina &amp; Review Manual</h1>
            <p class="text-xs text-slate-500">Setiap keputusan mencatat alasan tertulis, nama pemeriksa, dan waktu WIB. Seluruh item harus selesai sebelum dataset disetujui.</p>
        </div>
        <div x-show="selected.length > 0" x-cloak class="flex items-center gap-2 bg-indigo-50 border border-indigo-200 px-3 py-2 rounded-xl text-xs">
            <span class="font-bold text-indigo-900"><span x-text="selected.length"></span> dipilih:</span>
            <button type="button" @click="openAction(selected, 'Setujui Usulan Otomatis (Massal)')" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold">Setujui Usulan Massal</button>
            <button type="button" @click="openAction(selected, 'Buang Baris (Massal)')" class="px-2.5 py-1 rounded bg-rose-600 text-white font-semibold">Buang Massal</button>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3"><input type="checkbox" @change="toggleAll($event.target.checked)"></th>
                    <th class="p-3">ID Laporan &amp; Kolom</th>
                    <th class="p-3">Jenis Masalah &amp; Alasan Karantina</th>
                    <th class="p-3">Usulan Otomatis Sistem</th>
                    <th class="p-3">Status &amp; Pemeriksa</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($items as $item)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3"><input type="checkbox" value="{{ $item->id }}" x-model.number="selected"></td>
                        <td class="p-3">
                            <div class="font-mono font-bold text-slate-900">{{ $item->id_laporan }}</div>
                            <div class="font-mono text-indigo-600">{{ $item->kolom }}</div>
                        </td>
                        <td class="p-3 max-w-xs">
                            <span class="inline-block px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold mb-1">{{ $item->jenis_masalah }}</span>
                            <div class="text-slate-600">{{ $item->alasan }}</div>
                        </td>
                        <td class="p-3 text-slate-700 max-w-xs">{{ $item->usulan_otomatis }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $item->status === 'Menunggu Review' ? 'bg-amber-100 text-amber-800' : ($item->status === 'Dibuang' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-800') }}">
                                {{ $item->status }}
                            </span>
                            <div class="text-[11px] text-slate-400 mt-1">{{ $item->pemeriksa }} &bull; {{ $item->waktu_keputusan?->format('d M Y, H:i') ?? '-' }}</div>
                        </td>
                        <td class="p-3 text-right space-x-1 whitespace-nowrap">
                            <button type="button" @click="openAction([{{ $item->id }}], 'Perbaiki Baris Manual')" class="px-2 py-1 rounded border border-slate-300 hover:bg-slate-100 font-semibold">Perbaiki</button>
                            <button type="button" @click="openAction([{{ $item->id }}], 'Setujui Usulan Otomatis')" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold">Setujui Usulan</button>
                            <button type="button" @click="openAction([{{ $item->id }}], 'Buang Baris')" class="px-2 py-1 rounded bg-rose-600 text-white font-semibold">Buang</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900" x-text="modalAction"></h3>
            <form method="POST" action="{{ route('admin.quarantine.resolve') }}" class="space-y-3">
                @csrf
                <template x-for="id in targetIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <input type="hidden" name="action" :value="modalAction">
                <div x-show="modalAction === 'Perbaiki Baris Manual'">
                    <label class="block font-semibold text-slate-700 mb-1">Nilai Perbaikan Baru</label>
                    <input type="text" name="nilai_perbaikan" placeholder="Masukkan nilai valid..." class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Alasan Tertulis Keputusan (Wajib)</label>
                    <textarea name="alasan" rows="3" required placeholder="Contoh: Diverifikasi dengan berita acara laporan SPKT..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Keputusan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
