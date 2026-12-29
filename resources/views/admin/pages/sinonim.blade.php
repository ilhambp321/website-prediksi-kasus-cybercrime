@extends('layouts.admin')
@section('title', 'Pemetaan Sinonim (F-ADM-06)')

@section('content')
<div class="space-y-6"
     x-data="{
         previewOpen: false,
         loadingPreview: false,
         confirmId: '',
         kolom: 'Platform',
         lama: '',
         baru: 'Telegram',
         barisBerubah: 0,
         cleanWillChange: 0,
         unmappedCount: 0,
         conflictWarning: '',
         aggregationEffect: '',
         async loadImpact(id, k, l, b, fallbackCnt) {
             this.confirmId = id;
             this.kolom = k;
             this.lama = l;
             this.baru = b;
             this.barisBerubah = fallbackCnt || 0;
             this.loadingPreview = true;
             this.previewOpen = true;
             try {
                 const res = await fetch('{{ route('admin.sinonim.preview') }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         'Accept': 'application/json'
                     },
                     body: JSON.stringify({ atribut: k, mentah: l, baku: b })
                 });
                 if (res.ok) {
                     const d = await res.json();
                     this.barisBerubah = d.raw_matched ?? this.barisBerubah;
                     this.cleanWillChange = d.clean_will_change ?? 0;
                     this.unmappedCount = d.unmapped_count ?? 0;
                     this.conflictWarning = d.conflict_warning ?? '';
                     this.aggregationEffect = d.aggregation_effect ?? '';
                 }
             } catch (e) {}
             this.loadingPreview = false;
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Master Data &bull; F-ADM-06 &amp; F-ADM-28</span>
            <h1 class="text-2xl font-bold text-slate-900">Tabel Pemetaan Sinonim &amp; Pratinjau Dampak</h1>
            <p class="text-xs text-slate-500">Pemetaan variasi mentah (90 Jenis_Kejahatan, 126 Wilayah, 42 Platform, 10 Jenis_Kelamin, 16 Status_Kasus). Contoh P21 &rarr; Selesai wajib konfirmasi Admin.</p>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
            Versi Mapping: <strong class="font-mono">{{ $mappingVersion ?? 'MAP-v2.4' }}</strong> ({{ $mappingEffectiveDate ?? '01 Des 2026' }}) &bull; Perubahan menandai {{ $impactedSplitsCount ?? 0 }} split turunan &amp; memberi notifikasi Analis.
        </div>
    </div>

    <div class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap items-center gap-3 text-xs">
        <select x-model="kolom" class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
            @foreach (['Jenis_Kejahatan', 'Wilayah', 'Platform', 'Jenis_Kelamin_Korban', 'Status_Kasus', 'Modus'] as $a)
                <option value="{{ $a }}">{{ $a }}</option>
            @endforeach
        </select>
        <input type="text" x-model="lama" placeholder="Variasi tulisan mentah (mis. Telegram Bot)..." class="flex-1 min-w-[180px] px-3 py-2 border border-slate-300 rounded-lg">
        <span class="font-bold text-slate-400">&rarr;</span>
        <input type="text" x-model="baru" placeholder="Nilai baku Kamus_Data..." class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
        <button type="button" @click="if(lama.trim()) { loadImpact('', kolom, lama, baru, 0); }"
                class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
            Pratinjau Dampak &amp; Simpan
        </button>
    </div>

    <form method="GET" action="{{ route('admin.sinonim') }}" class="flex flex-wrap gap-3 text-xs">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari variasi mentah atau nilai baku..." class="px-3 py-2 border border-slate-300 rounded-lg bg-white flex-1 min-w-[200px]">
        <select name="atribut" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg bg-white">
            <option value="Semua" @selected($attr === 'Semua')>Semua Atribut</option>
            @foreach (['Jenis_Kejahatan', 'Wilayah', 'Platform', 'Jenis_Kelamin_Korban', 'Status_Kasus', 'Modus'] as $a)
                <option value="{{ $a }}" @selected($attr === $a)>{{ $a }}</option>
            @endforeach
        </select>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Atribut</th>
                    <th class="p-3.5">Variasi Tulisan Mentah</th>
                    <th class="p-3.5">Nilai Baku Kamus_Data</th>
                    <th class="p-3.5">Baris Terdampak</th>
                    <th class="p-3.5">Status Konfirmasi</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($synonyms as $syn)
                    <tr class="{{ $syn->perlu_konfirmasi ? 'bg-amber-50/50' : '' }}">
                        <td class="p-3.5 font-mono font-semibold text-indigo-700">{{ $syn->atribut }}</td>
                        <td class="p-3.5 font-mono text-rose-700">{{ $syn->mentah }}</td>
                        <td class="p-3.5 font-bold text-emerald-700">{{ $syn->baku }}</td>
                        <td class="p-3.5 font-mono">{{ number_format($syn->terdampak, 0, ',', '.') }} baris</td>
                        <td class="p-3.5">
                            @if ($syn->perlu_konfirmasi)
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold">Perlu Konfirmasi Admin</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Terkonfirmasi</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-right">
                            <button type="button"
                                    @click='loadImpact({{ $syn->id }}, @json($syn->atribut), @json($syn->mentah), @json($syn->baku), {{ $syn->terdampak }})'
                                    class="{{ $syn->perlu_konfirmasi ? 'px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold' : 'px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-100 font-medium' }}">
                                {{ $syn->perlu_konfirmasi ? 'Pratinjau & Konfirmasi' : 'Uji Dampak' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="previewOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="previewOpen = false" class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 text-xs border border-slate-200">
            <div class="text-indigo-700 font-bold text-sm">Pratinjau Dampak Perubahan Pemetaan (F-ADM-28)</div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div x-show="loadingPreview" class="text-indigo-600 font-semibold">Menghitung dampak nyata dari basis data...</div>
                <div class="flex justify-between"><span>Kolom Terdampak:</span><strong class="font-mono" x-text="kolom"></strong></div>
                <div class="flex justify-between">
                    <span>Nilai Lama &rarr; Nilai Baru:</span>
                    <strong><span class="text-rose-600" x-text="lama"></span> &rarr; <span class="text-emerald-700" x-text="baru"></span></strong>
                </div>
                <div class="flex justify-between"><span>Cocok pada Data RAW:</span><strong class="text-indigo-700" x-text="barisBerubah.toLocaleString('id-ID') + ' baris'"></strong></div>
                <div class="flex justify-between"><span>Akan Berubah pada CLEAN:</span><strong class="text-emerald-700" x-text="cleanWillChange.toLocaleString('id-ID') + ' baris'"></strong></div>
                <div class="flex justify-between"><span>Belum Terpetakan Saat Ini:</span><strong class="text-amber-700" x-text="unmappedCount.toLocaleString('id-ID') + ' baris'"></strong></div>
                <div class="flex justify-between"><span>Status Validasi Master:</span><strong x-text="conflictWarning || '-'"></strong></div>
                <div class="pt-1 border-t border-slate-200 text-[11px] text-slate-600" x-text="aggregationEffect"></div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900">
                <strong>Peringatan Status Dataset:</strong> Menyimpan perubahan pemetaan ini akan menandai status dataset aktif menjadi <strong>Draft</strong> agar dijalankan pembersihan ulang.
            </div>
            <form method="POST" action="{{ route('admin.sinonim.store') }}" class="flex justify-end gap-2">
                @csrf
                <input type="hidden" name="confirm_id" :value="confirmId">
                <input type="hidden" name="atribut" :value="kolom">
                <input type="hidden" name="mentah" :value="lama">
                <input type="hidden" name="baku" :value="baru">
                <button type="button" @click="previewOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold">Batalkan Perubahan</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-bold">Konfirmasi Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>
@endsection
