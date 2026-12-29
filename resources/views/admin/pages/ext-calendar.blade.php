@extends('layouts.admin')
@section('title', 'Kalender Eksternal (F-ADM-17)')

@section('content')
<div class="space-y-6" x-data="{ editModal: false, editId: '', editNama: '', editJenis: '', editAwal: '', editAkhir: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kalender &amp; Periode &bull; F-ADM-17</span>
            <h1 class="text-2xl font-bold text-slate-900">Kalender Eksternal (Tabel calendar_event)</h1>
            <p class="text-xs text-slate-500">Sumber resmi peristiwa kalender (pembaruan terakhir: <strong>{{ \Carbon\Carbon::parse($lastCalendarUpdate ?? now())->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.ext-calendar.store') }}" enctype="multipart/form-data" class="flex items-center gap-1.5 text-xs">
                @csrf
                <input type="file" name="calendar_file" accept=".csv,.ics,.txt" required class="w-44 text-[11px] text-slate-600">
                <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">Impor Berkas CSV/ICS</button>
            </form>
            <form method="POST" action="{{ route('admin.ext-calendar.store') }}">
                @csrf
                <input type="hidden" name="action" value="import_2026">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">[SIMULASI] Muat Event 2026</button>
            </form>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-900 space-y-1">
        <div><strong>Aturan Anti-Leakage Kalender:</strong> Analis hanya diizinkan memakai fitur kalender jika peristiwa tersebut memang diketahui sebelum periode prediksi. Korelasi waktu kalender tidak serta-merta dianggap hubungan sebab-akibat.</div>
    </div>

    <form method="POST" action="{{ route('admin.ext-calendar.store') }}" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-1 sm:grid-cols-6 gap-2.5 text-xs">
        @csrf
        <input type="text" name="nama" required placeholder="Nama peristiwa..." class="sm:col-span-2 px-3 py-2 border border-slate-300 rounded-lg">
        <select name="jenis" class="px-3 py-2 border border-slate-300 rounded-lg">
            <option>Hari Libur Nasional</option>
            <option>Cuti Bersama</option>
            <option>Ramadan &amp; Lebaran</option>
            <option>Harbolnas 11.11 / 12.12</option>
            <option>Periode Gajian</option>
            <option>Peristiwa Siber</option>
        </select>
        <input type="date" name="tanggal_awal" required class="px-3 py-2 border border-slate-300 rounded-lg" title="Tanggal Awal">
        <input type="date" name="tanggal_akhir" class="px-3 py-2 border border-slate-300 rounded-lg" title="Tanggal Akhir">
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Tambah Peristiwa</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Nama Peristiwa</th>
                    <th class="p-3.5">Jenis Hari/Peristiwa</th>
                    <th class="p-3.5">Rentang Tanggal</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($events as $evt)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $evt->nama }}</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">{{ $evt->jenis }}</span></td>
                        <td class="p-3.5 font-mono">{{ $evt->tanggal_awal->format('d M Y') }} s.d. {{ $evt->tanggal_akhir->format('d M Y') }}</td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex items-center gap-3">
                                <button type="button"
                                        @click='editId = {{ $evt->id }}; editNama = @json($evt->nama); editJenis = @json($evt->jenis); editAwal = "{{ $evt->tanggal_awal->format('Y-m-d') }}"; editAkhir = "{{ $evt->tanggal_akhir->format('Y-m-d') }}"; editModal = true'
                                        class="text-indigo-600 hover:underline font-semibold">Ubah</button>
                                <form method="POST" action="{{ route('admin.ext-calendar.delete', $evt) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-semibold">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="editModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Ubah Peristiwa Kalender Eksternal</h3>
            <form method="POST" :action="'{{ url('/admin/ext-calendar') }}/' + editId" class="space-y-3">
                @csrf
                @method('PUT')
                <input type="text" name="nama" x-model="editNama" required class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                <select name="jenis" x-model="editJenis" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                    <option>Hari Libur Nasional</option>
                    <option>Cuti Bersama</option>
                    <option>Ramadan &amp; Lebaran</option>
                    <option>Harbolnas 11.11 / 12.12</option>
                    <option>Periode Gajian</option>
                    <option>Peristiwa Siber</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="tanggal_awal" x-model="editAwal" required class="px-3 py-2 border border-slate-300 rounded-lg">
                    <input type="date" name="tanggal_akhir" x-model="editAkhir" class="px-3 py-2 border border-slate-300 rounded-lg">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
