@extends('layouts.admin')
@section('title', 'Penanganan Nilai Kosong (F-ADM-10)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-10</span>
        <h1 class="text-2xl font-bold text-slate-900">Penanganan Nilai Kosong &amp; Penanda Imputasi</h1>
        <p class="text-xs text-slate-500">Seluruh hasil imputasi wajib diberi penanda <code>is_imputed_*</code>. Usia &amp; jenis kelamin individu kosong tidak boleh diimputasi buatan.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kolom / Kelompok</th>
                    <th class="p-3.5">Kebijakan Standar (Bagian 5.2 &amp; 10)</th>
                    <th class="p-3.5">Jumlah Terdampak</th>
                    <th class="p-3.5">Kolom Penanda</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($policies as $pol)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $pol['kolom'] }}</td>
                        <td class="p-3.5 text-slate-700">{{ $pol['kebijakan'] }}</td>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ number_format($pol['jumlah'], 0, ',', '.') }} baris</td>
                        <td class="p-3.5 font-mono text-[11px]">
                            <span class="px-2 py-0.5 rounded {{ $pol['dapat'] ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-600' }}">{{ $pol['penanda'] }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-900">Inspeksi Baris Terimputasi / Pengisian (Log_Pengisian)</h3>
            <span class="text-indigo-700 font-semibold">Sampel dari {{ number_format(\App\Models\CellChangeLog::count(), 0, ',', '.') }} catatan Log_Pengisian</span>
        </div>
        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-2.5">ID_Laporan</th>
                        <th class="p-2.5">Kolom</th>
                        <th class="p-2.5">Nilai Hasil</th>
                        <th class="p-2.5">Status Sebelum</th>
                        <th class="p-2.5">Keterangan Metode</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logImputed as $l)
                        <tr>
                            <td class="p-2.5 font-mono font-bold">{{ $l->id_laporan }}</td>
                            <td class="p-2.5 font-mono">{{ $l->kolom }}</td>
                            <td class="p-2.5 font-semibold text-emerald-700">{{ $l->nilai_baru }}</td>
                            <td class="p-2.5 font-mono text-amber-700">{{ $l->nilai_lama }}</td>
                            <td class="p-2.5 text-slate-600">{{ $l->aturan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex justify-end">
        <form method="POST" action="{{ route('admin.missing.apply') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                Terapkan Kebijakan Imputasi
            </button>
        </form>
    </div>
</div>
@endsection
