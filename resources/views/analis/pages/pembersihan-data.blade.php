@extends('layouts.analis')
@section('title', 'Pembersihan Data & Usulan Kamus (FT-N-05)')

@section('content')
<div class="space-y-6" x-data="{ proposeModal: false, propAtribut: 'Platform', propLama: 'Telegram Bot', propBaru: 'Telegram' }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-05</span>
        <h1 class="text-2xl font-bold text-slate-900">Pembersihan Data &amp; Antrean Tinjauan Manual</h1>
        <p class="text-xs text-slate-500">Analis tidak mengubah kamus baku secara langsung; nilai tak dikenal diajukan ke antrean Usulan Admin (F-ADM-27).</p>
    </div>

    <form method="POST" action="{{ route('analis.pembersihan-data.run') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs items-end">
        @csrf
        <div>
            <label class="block font-bold text-slate-700 mb-1">Versi Kamus Baku Admin</label>
            <input type="text" readonly value="Kamus_Data_Resmi (Terkunci Admin)" class="w-full px-3 py-2 bg-slate-100 border border-slate-300 rounded-xl font-mono text-slate-600">
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Arah Tanggal Ambigu</label>
            <select name="arah_tanggal" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-semibold">
                <option value="dd/mm/yyyy">dd/mm/yyyy (Bawaan Indonesia)</option>
                <option value="mm/dd/yyyy">mm/dd/yyyy</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Perlakuan Nilai Tidak Wajar</label>
            <select name="perlakuan_anomali" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-semibold">
                <option>Kosongkan lalu isi (Bawaan)</option>
                <option>Koreksi manual</option>
                <option>Keluarkan dari analisis</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
            Sinkronkan Pratinjau Pembersihan
        </button>
    </form>

    {{-- Antrean Tinjauan & Ajukan Usulan Kamus --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-bold text-sm text-slate-900">Pemetaan Sinonim &amp; Usulan Kamus ke Admin</h3>
            <button type="button" @click="proposeModal = true" class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white font-bold">
                + Ajukan Usulan Kamus ke Admin
            </button>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach ($myProposals as $prop)
                <div class="py-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-bold text-indigo-700 mr-1">{{ $prop->kode }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold mr-2">{{ $prop->atribut }}</span>
                        <span class="font-mono">{{ $prop->nilai_lama }} &rarr; <strong>{{ $prop->nilai_usulan }}</strong></span>
                        <div class="text-[11px] text-slate-500 mt-0.5">Alasan: {{ $prop->alasan }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full font-bold {{ $prop->status === 'Diterima' ? 'bg-emerald-100 text-emerald-800' : ($prop->status === 'Ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ $prop->status }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Log Perubahan Sel Nyata dari DB --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-900">Sampel Log Perubahan Sel Otomatis (Dari <code>cell_change_logs</code>)</h3>
            <a href="{{ route('analis.pengisian-kosong') }}" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Lanjut Pengisian Kosong &rarr;</a>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3">ID_Laporan</th>
                    <th class="p-3">Kolom</th>
                    <th class="p-3">Nilai Lama &rarr; Nilai Baru</th>
                    <th class="p-3">Aturan / Metode</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($recentLogs as $lg)
                    <tr>
                        <td class="p-3 font-mono font-bold">{{ $lg->id_laporan }}</td>
                        <td class="p-3 font-mono text-indigo-700">{{ $lg->kolom }}</td>
                        <td class="p-3 font-mono"><span class="text-slate-400 line-through mr-1">{{ $lg->nilai_lama ?: '(kosong)' }}</span> &rarr; <strong class="text-emerald-700">{{ $lg->nilai_baru }}</strong></td>
                        <td class="p-3 text-slate-600">{{ $lg->aturan }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Modal Ajukan Usulan --}}
    <div x-show="proposeModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="proposeModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Ajukan Usulan Pemetaan Kamus ke Admin</h3>
            <form method="POST" action="{{ route('analis.pembersihan-data.propose') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-semibold mb-1">Atribut Kamus</label>
                    <select name="atribut" x-model="propAtribut" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                        <option>Platform</option>
                        <option>Jenis_Kejahatan</option>
                        <option>Modus</option>
                        <option>Wilayah</option>
                        <option>Status_Kasus</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nilai Mentah Ditemukan</label>
                    <input type="text" name="nilai_lama" x-model="propLama" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nilai Baku yang Diusulkan</label>
                    <input type="text" name="nilai_usulan" x-model="propBaru" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Alasan Pemetaan</label>
                    <textarea name="alasan" rows="2" required placeholder="Jelaskan alasan pembakuan nilai..." class="w-full px-3 py-2 border border-slate-300 rounded-lg"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="proposeModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-bold">Kirim Usulan ke Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
