@extends('layouts.analis')
@section('title', 'Pengisian Nilai Kosong Reproduktif (FT-N-06)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-06</span>
            <h1 class="text-2xl font-bold text-slate-900">Pengisian Nilai Kosong Reproduktif (Log_Pengisian)</h1>
            <p class="text-xs text-slate-500">Memisahkan sel kosong sah (Usia &amp; Jenis Kelamin non-Individu) dari sel yang wajib diestimasi untuk analisis agregat.</p>
        </div>
        <form method="POST" action="{{ route('analis.pengisian-kosong.run') }}" class="flex flex-wrap items-center gap-2 text-xs">
            @csrf
            <label class="font-bold text-slate-700">Seed Reproduktif:</label>
            <input type="number" name="seed" value="{{ $seed }}" class="w-20 px-2.5 py-2 border border-slate-300 rounded-xl font-mono font-bold">
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700">Jalankan Imputasi</button>
            <a href="{{ route('analis.pengisian-kosong.export') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white font-semibold">Unduh Log CSV</a>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kolom</th>
                    <th class="p-3.5">Kosong Sah</th>
                    <th class="p-3.5">Terisi (Diimputasi)</th>
                    <th class="p-3.5">Metode Imputasi Bawaan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($imputationSummary as $row)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $row['kolom'] }}</td>
                        <td class="p-3.5 font-mono text-slate-500">{{ number_format($row['kosong_sah'], 0, ',', '.') }}</td>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ number_format($row['terisi'], 0, ',', '.') }}</td>
                        <td class="p-3.5 text-slate-700">{{ $row['metode'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="flex flex-wrap justify-between items-center gap-2">
            <h3 class="font-bold text-sm text-slate-900">Pratinjau Hasil Pengisian (Sel Terimputasi Disorot Warna)</h3>
            <a href="{{ route('analis.agregasi-ts') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold">Lanjut ke Agregasi Time Series &rarr;</a>
        </div>
        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left border-collapse font-mono text-[11px]">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="p-2.5">ID_Laporan</th>
                        <th class="p-2.5">Tanggal_Lapor</th>
                        <th class="p-2.5">Jenis_Kejahatan</th>
                        <th class="p-2.5">Kerugian_Rp (Bulat Rp10.000)</th>
                        <th class="p-2.5">Penanda Imputasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($imputedRows as $ir)
                        <tr>
                            <td class="p-2.5 font-bold">{{ $ir->id_laporan }}</td>
                            <td class="p-2.5 {{ $ir->is_imputed_tgl_lapor ? 'bg-amber-100 text-amber-950 font-bold' : '' }}">
                                {{ $ir->tanggal_lapor?->format('Y-m-d') }} {{ $ir->is_imputed_tgl_lapor ? '[IMPUTED]' : '' }}
                            </td>
                            <td class="p-2.5 {{ $ir->is_imputed_jenis_kejahatan ? 'bg-amber-100 text-amber-950 font-bold' : '' }}">
                                {{ $ir->jenis_kejahatan }} {{ $ir->is_imputed_jenis_kejahatan ? '[IMPUTED]' : '' }}
                            </td>
                            <td class="p-2.5 {{ $ir->is_imputed_kerugian ? 'bg-amber-100 text-amber-950 font-bold' : '' }}">
                                Rp {{ number_format($ir->kerugian_rp, 0, ',', '.') }} {{ $ir->is_imputed_kerugian ? '[IMPUTED]' : '' }}
                            </td>
                            <td class="p-2.5 font-sans text-slate-600">Seed={{ $seed }} &bull; Tercatat pada Log_Pengisian</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
