@extends('layouts.pimpinan')
@section('title', 'Sebaran Wilayah & Peta Provinsi (FT-P-05)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Sebaran Geografis &bull; FT-P-05</span>
            <h1 class="text-2xl font-bold text-slate-900">Sebaran Wilayah (14 Provinsi Terdata) &amp; Tingkat Kerawanan</h1>
            <p class="text-xs text-slate-500">Cakupan data hanya 14 provinsi dalam <code>data_kasus_bersih.csv</code>; provinsi Indonesia lainnya bertanda <strong>Tidak ada data</strong> (tidak diasumsikan nol).</p>
        </div>
        <a href="{{ route('pimpinan.catatan', ['konteks' => 'Sebaran Wilayah (FT-P-05)']) }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
            Beri Arahan Wilayah
        </a>
    </div>

    <div class="p-3.5 rounded-2xl bg-blue-50 border border-blue-200 text-xs text-blue-950 space-y-1">
        <div><strong>Definisi Tingkat Kerawanan &amp; Cakupan 14 Provinsi:</strong> Tingkat kerawanan dihitung berdasarkan porsi pangsa kasus terhadap total 14 provinsi (Tinggi &ge; 10%, Sedang 5&ndash;10%, Rendah &lt; 5%). Provinsi di luar daftar 14 provinsi ini berstatus <strong>Tidak ada data</strong>.</div>
        <div>Metrik TEST global nasional ({{ ($lrExperiment ?? $rfExperiment)?->test_smape ?? '-' }}%) tidak langsung mencerminkan akurasi per wilayah kecil.</div>
    </div>

    @include('partials.interactive-charts-and-map')

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-900 text-white uppercase text-[11px]">
                <tr>
                    <th class="p-3">Peringkat</th>
                    <th class="p-3">Provinsi</th>
                    <th class="p-3">Jumlah Kasus</th>
                    <th class="p-3">Total Kerugian (Rp)</th>
                    <th class="p-3">Kejahatan Dominan</th>
                    <th class="p-3">Proyeksi Bulanan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($allProvincesTable as $idx => $p)
                    <tr>
                        <td class="p-3 font-mono">{{ $p['tersedia'] ? '#' . ($idx + 1) : '-' }}</td>
                        <td class="p-3 font-bold text-slate-900">{{ $p['wilayah'] }}</td>
                        <td class="p-3 font-mono">
                            @if ($p['tersedia'])
                                {{ number_format($p['total'], 0, ',', '.') }}
                            @else
                                <span class="italic text-slate-400">Data Tidak Tersedia</span>
                            @endif
                        </td>
                        <td class="p-3 font-mono">{{ $p['tersedia'] ? 'Rp ' . number_format($p['kerugian_rp'], 0, ',', '.') : '-' }}</td>
                        <td class="p-3">{{ $p['top_crime'] }}</td>
                        <td class="p-3 font-mono font-bold text-blue-700">
                            @if (!$p['tersedia'])
                                <span class="text-slate-400 font-sans font-normal">-</span>
                            @elseif ($p['pred_jan'] !== null)
                                {{ number_format($p['pred_jan'], 0, ',', '.') }} kasus
                            @else
                                <span class="text-slate-400 font-sans font-normal italic">Belum tersedia publikasi wilayah</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
