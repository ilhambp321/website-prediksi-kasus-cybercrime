@extends('layouts.analis')
@section('title', 'Laporan Teknis & Ekspor (FT-N-19)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Publikasi &amp; Pemantauan &bull; FT-N-19</span>
        <h1 class="text-2xl font-bold text-slate-900">Laporan Teknis &amp; Ekspor Dokumentasi Analis</h1>
        <p class="text-xs text-slate-500">Mencantumkan sumber versi dataset, model, parameter, dan metrik evaluasi yang relevan.</p>
    </div>

    {{-- Ekspor Excel (.xlsx) Multi-Sheet Batch 6 Konfigurasi (4.21) --}}
    <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-sm space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm text-slate-900">Ekspor Workbook Excel (.xlsx) Lengkap per Batch (4.21)</h2>
                <p class="text-slate-500">Mencakup sheet Metadata &amp; 4 Model + Naive, Split 70:30, Prediksi Mingguan (Mentah &amp; Rekonsiliasi), Bulanan Eksperimental, dan Skenario Proyeksi 2026&ndash;2035.</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @forelse ($batches ?? [] as $b)
                <a href="{{ route('analis.laporan-teknis.excel', $b) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                    Unduh Excel {{ $b->batch_id }} (.xlsx)
                </a>
            @empty
                <span class="text-slate-400">Belum ada batch tersedia untuk ekspor Excel multi-sheet.</span>
            @endforelse
        </div>
    </div>

    <form method="POST" action="{{ route('analis.laporan-teknis.generate') }}" class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-end gap-4 text-xs">
        @csrf
        <div class="flex-1 min-w-[220px]">
            <label class="block font-bold text-slate-700 mb-1">Jenis Laporan Teknis</label>
            <select name="jenis" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                <option selected>Evaluasi 4 Konfigurasi &amp; Baseline Naive (LR/RF Mingguan &amp; Bulanan)</option>
                <option>Ringkasan Skenario Proyeksi 2026–2035 (Bukan Prediksi Teruji)</option>
                <option>Ringkasan Kualitas Data Bersih (60.583 Baris CSV 15 Kolom &amp; 80 Outlier)</option>
                <option>Hasil Prediksi Horizon Wajar &amp; Interval Ketidakpastian 95%</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Format Keluaran</label>
            <select name="format" class="px-4 py-2.5 border border-slate-300 rounded-xl font-bold">
                <option value="PDF">PDF</option>
                <option value="Excel">Excel (.xlsx)</option>
                <option value="CSV">CSV</option>
            </select>
        </div>
        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
            Buat &amp; Catat Laporan
        </button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">ID</th>
                    <th class="p-3.5">Jenis Laporan</th>
                    <th class="p-3.5">Versi Sumber</th>
                    <th class="p-3.5">Format</th>
                    <th class="p-3.5">Waktu Dibuat</th>
                    <th class="p-3.5 text-right">Unduh</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reports as $rep)
                    <tr>
                        <td class="p-3.5 font-mono font-bold">{{ $rep->kode }}</td>
                        <td class="p-3.5 font-bold text-slate-900">{{ $rep->jenis }}</td>
                        <td class="p-3.5 font-mono">{{ $rep->versi_sumber }}</td>
                        <td class="p-3.5 font-bold text-indigo-700">{{ $rep->format }}</td>
                        <td class="p-3.5 text-slate-500">{{ $rep->waktu }}</td>
                        <td class="p-3.5 text-right">
                            <a href="{{ route('analis.laporan-teknis.download', $rep) }}" class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold">
                                Unduh {{ $rep->format }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-6 text-center text-slate-400">Belum ada laporan teknis dibuat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
