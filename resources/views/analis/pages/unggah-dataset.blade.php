@extends('layouts.analis')
@section('title', 'Unggah Dataset (FT-N-02)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-02</span>
        <h1 class="text-2xl font-bold text-slate-900">Unggah Dataset Mentah (.xlsx / .csv)</h1>
        <p class="text-xs text-slate-500">Berkas asli disimpan apa adanya sebagai versi baru dan tidak pernah ditimpa.</p>
    </div>

    <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
        <strong>Workspace Eksperimen Analis (FT-N-02):</strong> Unggah satu berkas mentah utuh; berkas eksperimen Analis tidak menggantikan dataset resmi yang ditetapkan Admin. Split kronologis 70:30 dibentuk Analis pada tahap Pembagian Data (FT-N-23).
    </div>

    <form method="POST" action="{{ route('analis.unggah-dataset.store') }}" enctype="multipart/form-data"
          class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Nama Dataset</label>
                <input type="text" name="nama_dataset" required value="Dataset_Cybercrime_2023_2025_Analis"
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Pilihan Sheet (Bawaan: Data_Laporan_Mentah)</label>
                <select name="sheet" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono">
                    <option value="Data_Laporan_Mentah">Data_Laporan_Mentah (Bawaan)</option>
                    <option value="Kamus_Data">Kamus_Data</option>
                    <option value="Catatan_Sumber">Catatan_Sumber</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Periode Awal &amp; Akhir</label>
                <div class="flex gap-2">
                    <input type="date" name="periode_awal" value="2023-01-01" class="flex-1 px-3 py-2 border border-slate-300 rounded-xl">
                    <input type="date" name="periode_akhir" value="2025-12-31" class="flex-1 px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Sumber Data &amp; Catatan</label>
                <input type="text" name="catatan_sumber" value="Direktorat Tindak Pidana Siber" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
        </div>

        <div class="border-2 border-dashed border-indigo-300 bg-indigo-50/30 rounded-2xl p-6 text-center space-y-3">
            <div class="font-bold text-sm text-slate-900">Pilih Berkas .xlsx atau .csv (Opsional Simulasi / Unggah Nyata)</div>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <input type="file" name="file" accept=".xlsx,.csv" class="text-xs file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-indigo-600 file:text-white file:font-semibold">
                <select name="simulasi" class="px-3 py-2 border border-slate-300 rounded-xl bg-white font-semibold">
                    <option value="valid">[DATA SIMULASI] Validasi 13 Kolom Lengkap (Tanpa File)</option>
                    <option value="missing-col">[DATA SIMULASI] Kolom Wajib Hilang</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700">
                    Periksa &amp; Simpan Versi Dataset
                </button>
            </div>
        </div>

        <div>
            <div class="font-bold text-slate-700 mb-2">Pemeriksaan 13 Kolom Wajib:</div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($requiredCols as $idx => $col)
                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 font-mono text-[11px]">
                        {{ $idx + 1 }}. {{ $col }}
                    </span>
                @endforeach
            </div>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 font-bold text-xs uppercase text-slate-600">Riwayat Versi Dataset (Tidak Pernah Ditimpa)</div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-500">
                    <th class="p-3">Versi &amp; Berkas</th>
                    <th class="p-3">Pengunggah &amp; Waktu</th>
                    <th class="p-3">Baris RAW / CLEAN</th>
                    <th class="p-3">Status Siklus Hidup</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($datasets as $ds)
                    <tr>
                        <td class="p-3">
                            <span class="font-mono font-bold text-indigo-700 mr-1.5">{{ $ds->versi }}</span>
                            <strong class="text-slate-900">{{ $ds->nama_berkas }}</strong>
                            <div class="text-[11px] text-slate-400 font-mono">{{ $ds->checksum }}</div>
                        </td>
                        <td class="p-3 text-slate-600">{{ $ds->pengunggah }}<br>{{ $ds->waktu_unggah?->format('d M Y, H:i') }} WIB</td>
                        <td class="p-3 font-mono">{{ number_format($ds->baris_raw, 0, ',', '.') }} / {{ number_format($ds->baris_clean, 0, ',', '.') }}</td>
                        <td class="p-3">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $ds->status === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $ds->aktif ? 'DATASET RESMI (' . $ds->status . ')' : $ds->status }}
                            </span>
                        </td>
                        <td class="p-3 text-right">
                            <a href="{{ route('analis.unggah-dataset.download', $ds) }}" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold">Unduh Sampel CSV</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
