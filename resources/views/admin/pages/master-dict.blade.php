@extends('layouts.admin')
@section('title', 'Master Data & Kamus (F-ADM-05)')

@section('content')
<div class="space-y-5" x-data="{ editModal: false, editId: '', editNilai: '', editDipakai: 0 }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Master Data &bull; F-ADM-05</span>
            <h1 class="text-2xl font-bold text-slate-900">Master Data &amp; Kamus_Data (8 Entitas Baku)</h1>
            <p class="text-xs text-slate-500">Acuan normalisasi dari sheet <code>Kamus_Data</code> beserta jumlah penggunaan riil pada data CLEAN.</p>
        </div>
        <div class="px-3.5 py-2 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
            Versi Mapping: <strong class="font-mono">{{ $mappingVersion ?? 'MAP-v2.4' }}</strong> &bull; Berlaku: <strong>{{ $mappingEffectiveDate ?? '01 Des 2026' }}</strong> &bull; Dampak: <strong>{{ $impactedSplitsCount ?? 0 }} split turunan</strong>
        </div>
    </div>

    <div class="flex flex-wrap gap-1.5">
        @foreach ($entities as $ent)
            <a href="{{ route('admin.master-dict', ['entitas' => $ent]) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $selected === $ent ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                {{ $ent }} ({{ $countsByEntity[$ent] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
        <form method="POST" action="{{ route('admin.master-dict.store') }}" class="flex gap-2 text-xs">
            @csrf
            <input type="hidden" name="entitas" value="{{ $selected }}">
            <input type="text" name="nilai" required placeholder="Tambah nilai baku baru untuk {{ $selected }}..." class="flex-1 px-3 py-2 border border-slate-300 rounded-lg">
            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Tambah Nilai Baku</button>
        </form>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                        <th class="p-3">Kode</th>
                        <th class="p-3">Nilai Baku Kamus_Data</th>
                        <th class="p-3">Penggunaan pada Data CLEAN</th>
                        <th class="p-3">Status</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $item)
                        <tr>
                            <td class="p-3 font-mono font-bold text-slate-500">{{ $item->kode }}</td>
                            <td class="p-3 font-bold text-slate-900">{{ $item->nilai }}</td>
                            <td class="p-3 font-mono text-indigo-700">{{ number_format($item->dipakai, 0, ',', '.') }} baris</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $item->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click='editId = {{ $item->id }}; editNilai = @json($item->nilai); editDipakai = {{ $item->dipakai }}; editModal = true'
                                            class="px-2.5 py-1 rounded border border-indigo-200 text-indigo-700 hover:bg-indigo-50 font-semibold">
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ route('admin.master-dict.toggle', $item) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-100 font-semibold">
                                            {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="editModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Ubah Nilai Baku Master Data ({{ $selected }})</h3>
            <div x-show="editDipakai > 0" class="p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900">
                <strong>Peringatan Pemakaian:</strong> Nilai ini dipakai di <strong x-text="editDipakai.toLocaleString('id-ID')"></strong> baris data bersih. Perubahan memicu tinjauan pembersihan ulang tanpa mengubah histori secara diam-diam.
            </div>
            <form method="POST" :action="'{{ url('/admin/master-dict') }}/' + editId" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nilai Baku Baru</label>
                    <input type="text" name="nilai" x-model="editNilai" required class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Alasan Perubahan (Audit Log)</label>
                    <input type="text" name="alasan" required placeholder="Alasan perubahan kamus baku..." class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan &amp; Catat Versi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
