@extends('layouts.admin')
@section('title', 'Pembersihan Otomatis (F-ADM-08)')

@section('content')
@php
    $steps = [
        '1. Trim & Normalisasi Teks', '2. Parsing Tanggal & Angka', '3. Pemetaan Sinonim',
        '4. Deduplikasi', '5. Validasi Rentang & Logika', '6. Imputasi Nilai Kosong',
        '7. Deteksi Outlier', '8. Pengalihan ke Karantina', '9. Pembuatan Laporan Kualitas',
    ];
    $ran = !empty($result);
@endphp
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-08</span>
        <h1 class="text-2xl font-bold text-slate-900">Pembersihan Otomatis &amp; Simulasi Dry Run</h1>
        <p class="text-xs text-slate-500">Eksekusi berurutan 9 langkah standar Bagian 5.2 dengan parser multi-format Indonesia dan kolom penanda <code>is_imputed_*</code>.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Urutan Eksekusi Pembersihan Baku (Wajib Berurutan)</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
            @foreach ($steps as $st)
                <div class="p-3 rounded-xl border flex items-center justify-between {{ $ran ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700' }}">
                    <span>{{ $st }}</span>
                    @if ($ran)
                        <span class="text-emerald-600 font-bold">&#10003;</span>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs pt-2">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-bold text-slate-800">Parser Tanggal Multi-Format</div>
                <div class="font-mono text-[11px] text-slate-600 mt-1">Excel Serial 44927 &rarr; 2023-01-01<br>"01/01/2023" &rarr; 2023-01-01</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-bold text-slate-800">Parser Usia Korban</div>
                <div class="font-mono text-[11px] text-slate-600 mt-1">"20 tahun" &rarr; 20<br>"-", "-1", "999" &rarr; NULL (Tidak Diketahui)</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="font-bold text-slate-800">Parser Nominal Kerugian_Rp</div>
                <div class="font-mono text-[11px] text-slate-600 mt-1">"Rp 1.790.000" &rarr; 1790000<br>"1,6 jt" &rarr; 1600000</div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <form method="POST" action="{{ route('admin.cleaning.run') }}">
                @csrf
                <input type="hidden" name="mode" value="dry-run">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm">
                    Jalankan Dry Run (Simulasi Tanpa Simpan)
                </button>
            </form>
            <form method="POST" action="{{ route('admin.cleaning.run') }}">
                @csrf
                <input type="hidden" name="mode" value="execute">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                    Jalankan Pembersihan Otomatis
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="px-2.5 py-0.5 rounded font-bold {{ ($result['mode'] ?? '') === 'dry-run' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ ($result['mode'] ?? '') === 'dry-run' ? 'HASIL SIMULASI DRY RUN (BELUM DISIMPAN)' : 'TABEL CLEAN TERSIMPAN (STATUS: ' . strtoupper($activeDataset?->status ?? 'BELUM ADA') . ')' }}
                </span>
                <h3 class="font-bold text-sm text-slate-900 mt-1">Pratinjau Hasil Pembersihan &amp; Kolom Penanda Imputasi (is_imputed_*)</h3>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.changelog') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold hover:bg-slate-50">Buka Log Perubahan</a>
                <a href="{{ route('admin.quality-report') }}" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Buka Laporan Kualitas</a>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left border-collapse font-mono text-[11px]">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="p-2.5">ID_Laporan</th>
                        <th class="p-2.5">Tanggal_Lapor</th>
                        <th class="p-2.5">Jenis_Kejahatan</th>
                        <th class="p-2.5">Wilayah</th>
                        <th class="p-2.5">Kerugian_Rp</th>
                        <th class="p-2.5">is_imputed_kerugian</th>
                        <th class="p-2.5">Usia_Korban</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($sampleClean as $row)
                        <tr>
                            <td class="p-2.5 font-bold">{{ $row->id_laporan }}</td>
                            <td class="p-2.5">{{ $row->tanggal_lapor?->format('Y-m-d') }}</td>
                            <td class="p-2.5">{{ $row->jenis_kejahatan }}</td>
                            <td class="p-2.5">{{ $row->wilayah }}</td>
                            <td class="p-2.5">Rp {{ number_format($row->kerugian_rp, 0, ',', '.') }}</td>
                            <td class="p-2.5 {{ $row->is_imputed_kerugian ? 'text-amber-700 font-bold' : 'text-slate-400' }}">{{ $row->is_imputed_kerugian ? 'TRUE' : 'FALSE' }}</td>
                            <td class="p-2.5">{{ $row->usia_korban ?? 'Tidak Diketahui' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
