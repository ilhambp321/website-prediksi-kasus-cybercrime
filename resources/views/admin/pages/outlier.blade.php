@extends('layouts.admin')
@section('title', 'Penanganan Outlier (F-ADM-11)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-11</span>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Tampilan Outlier_Kerugian ({{ number_format($outliers->total(), 0, ',', '.') }} Kasus)</h1>
        <p class="text-xs text-slate-500">Dari <code>data_kasus_bersih.csv</code>, terdapat {{ number_format($outliers->total(), 0, ',', '.') }} kasus berpenanda <code>Outlier_Kerugian = 1</code>. Nilai asli <code>Kerugian_Rp</code> tidak pernah diubah atau dihapus; Anda cukup memilih sertakan atau kecualikan dari statistik tampilan.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <div class="font-bold text-slate-500 uppercase">Seluruh Data Terisi ({{ number_format($allStats->cnt ?? 0, 0, ',', '.') }} Kasus)</div>
            <div class="grid grid-cols-2 gap-2 mt-2">
                <div><span class="text-slate-400 block">Total Kerugian</span><strong class="text-sm text-rose-600">Rp {{ number_format(($allStats->sum_rp ?? 0) / 1000000000000, 2, ',', '.') }} T</strong></div>
                <div><span class="text-slate-400 block">Rata-rata / Median</span><strong class="text-sm text-slate-900">Rp {{ number_format(($allStats->avg_rp ?? 0) / 1000000, 2, ',', '.') }} Jt / 5,56 Jt</strong></div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <div class="font-bold text-emerald-700 uppercase">Tanpa Outlier ({{ number_format($nonOutlierStats->cnt ?? 0, 0, ',', '.') }} Kasus)</div>
            <div class="grid grid-cols-2 gap-2 mt-2">
                <div><span class="text-slate-400 block">Total Kerugian</span><strong class="text-sm text-emerald-700">Rp {{ number_format(($nonOutlierStats->sum_rp ?? 0) / 1000000000000, 2, ',', '.') }} T</strong></div>
                <div><span class="text-slate-400 block">Rata-rata / Median</span><strong class="text-sm text-slate-900">Rp {{ number_format(($nonOutlierStats->avg_rp ?? 0) / 1000000, 2, ',', '.') }} Jt / 5,55 Jt</strong></div>
            </div>
        </div>
        <div class="bg-indigo-50 p-4 rounded-2xl border border-indigo-200">
            <div class="font-bold text-indigo-800 uppercase">Tampilan Aktif Saat Ini ({{ $excludedCount }} Dikecualikan)</div>
            <div class="grid grid-cols-2 gap-2 mt-2">
                <div><span class="text-indigo-600 block">Total Terhitung</span><strong class="text-sm text-indigo-900">Rp {{ number_format(($activeViewStats->sum_rp ?? 0) / 1000000000000, 2, ',', '.') }} T</strong></div>
                <div><span class="text-indigo-600 block">Rata-rata Aktif</span><strong class="text-sm text-indigo-900">Rp {{ number_format(($activeViewStats->avg_rp ?? 0) / 1000000, 2, ',', '.') }} Jt</strong></div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">ID_Laporan</th>
                    <th class="p-3.5">Jenis Kejahatan &amp; Wilayah</th>
                    <th class="p-3.5">Kerugian_Rp (Nilai Asli Utuh)</th>
                    <th class="p-3.5">Status Tampilan</th>
                    <th class="p-3.5 text-right">Aksi (Sertakan / Kecualikan)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($outliers as $row)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-slate-900">{{ $row->id_laporan }}</td>
                        <td class="p-3.5">{{ $row->jenis_kejahatan }} <span class="block text-[11px] text-slate-400">{{ $row->wilayah }} &bull; {{ $row->tanggal_lapor?->format('Y-m-d') }}</span></td>
                        <td class="p-3.5 font-mono font-bold text-rose-700">Rp {{ number_format($row->kerugian_rp, 0, ',', '.') }}</td>
                        <td class="p-3.5">
                            @if ($row->outlier_excluded)
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">Dikecualikan dari Statistik</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Disertakan dalam Statistik</span>
                            @endif
                        </td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex gap-1.5">
                                <form method="POST" action="{{ route('admin.outlier.handle', $row) }}">
                                    @csrf
                                    <input type="hidden" name="tindakan" value="Sertakan dalam Statistik">
                                    <button type="submit" class="px-2.5 py-1 rounded border {{ !$row->outlier_excluded ? 'bg-emerald-600 text-white border-emerald-600' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }} font-semibold">Sertakan</button>
                                </form>
                                <form method="POST" action="{{ route('admin.outlier.handle', $row) }}">
                                    @csrf
                                    <input type="hidden" name="tindakan" value="Kecualikan dari Statistik">
                                    <button type="submit" class="px-2.5 py-1 rounded border {{ $row->outlier_excluded ? 'bg-amber-600 text-white border-amber-600' : 'border-amber-300 text-amber-800 hover:bg-amber-50' }} font-semibold">Kecualikan</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-3 border-t border-slate-200">{{ $outliers->links() }}</div>
    </div>
</div>
@endsection
