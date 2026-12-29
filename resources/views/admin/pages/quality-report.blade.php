@extends('layouts.admin')
@section('title', 'Laporan Kualitas & Profil Dataset (F-ADM-14)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-14</span>
            <h1 class="text-2xl font-bold text-slate-900">Laporan Kualitas &amp; Profil Dataset Bersih ({{ $dataset?->versi ?? '-' }})</h1>
            <p class="text-xs text-slate-500">Ringkasan pembersihan eksternal serta profil data bersih <code>data_kasus_bersih.csv</code> sebelum persetujuan dataset resmi.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.quality-report.download', 'pdf') }}" class="px-3.5 py-2 rounded-xl bg-rose-600 text-white text-xs font-semibold flex items-center gap-1.5">Unduh PDF</a>
            <a href="{{ route('admin.quality-report.download', 'csv') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold flex items-center gap-1.5">Unduh CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 block">Total Baris Bersih</span>
            <strong class="text-lg text-emerald-600">{{ number_format($cleanProfile['total_rows'], 0, ',', '.') }}</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 block">Ada_Nilai_Diisi = 1</span>
            <strong class="text-lg text-indigo-600">{{ number_format($cleanProfile['ada_nilai_diisi'], 0, ',', '.') }}</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 block">Outlier_Kerugian = 1</span>
            <strong class="text-lg text-amber-600">{{ number_format($cleanProfile['outlier_kerugian'], 0, ',', '.') }}</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 block">Hari Tanpa Data</span>
            <strong class="text-lg text-rose-600">{{ number_format($cleanProfile['empty_days'], 0, ',', '.') }} hari</strong>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200">
            <span class="text-slate-500 block">Skor Kualitas Live</span>
            <strong class="text-lg text-slate-900">{{ number_format($liveQuality['score'] ?? $dataset->skor_kualitas, 1, ',', '.') }}%</strong>
        </div>
    </div>

    <div class="p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div><span class="text-indigo-600 block">Kelengkapan</span><strong>{{ number_format($liveQuality['completeness'] ?? 0, 1, ',', '.') }}%</strong></div>
        <div><span class="text-indigo-600 block">Validitas</span><strong>{{ number_format($liveQuality['validity'] ?? 0, 1, ',', '.') }}%</strong></div>
        <div><span class="text-indigo-600 block">Konsistensi</span><strong>{{ number_format($liveQuality['consistency'] ?? 0, 1, ',', '.') }}%</strong></div>
        <div><span class="text-indigo-600 block">Deduplikasi</span><strong>{{ number_format($liveQuality['deduplication'] ?? 0, 1, ',', '.') }}%</strong></div>
        <div><span class="text-indigo-600 block">Periode Data</span><strong class="font-mono">{{ $liveQuality['date_range'] ?? '2023-01-01 s.d. 2025-12-31' }}</strong></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-900">Ringkasan Hasil Pembersihan Eksternal &amp; Profil Kolom Kosong Sah</div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Indikator Kualitas</th>
                    <th class="p-3.5">Ringkasan Data Mentah (Sumber Eksternal)</th>
                    <th class="p-3.5">Kondisi Data Bersih Saat Ini</th>
                    <th class="p-3.5">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr>
                    <td class="p-3.5 font-semibold">Deduplikasi &amp; ID Laporan</td>
                    <td class="p-3.5">642 duplikat persis &amp; 104 ID berulang</td>
                    <td class="p-3.5 font-mono text-emerald-700 font-bold">{{ number_format($cleanProfile['total_rows'], 0, ',', '.') }} baris unik</td>
                    <td class="p-3.5">Sudah dibersihkan sebelum impor CSV</td>
                </tr>
                <tr>
                    <td class="p-3.5 font-semibold">Tanggal_Kejadian Kosong</td>
                    <td class="p-3.5">318 baris kosong / tidak valid</td>
                    <td class="p-3.5 font-mono">{{ number_format($cleanProfile['null_tgl_kejadian'], 0, ',', '.') }} baris kosong (NULL)</td>
                    <td class="p-3.5">Dipertahankan kosong (tidak diisi paksa)</td>
                </tr>
                <tr>
                    <td class="p-3.5 font-semibold">Usia_Korban &amp; Jenis_Kelamin_Korban</td>
                    <td class="p-3.5">203 usia di luar 15&ndash;90 dibersihkan; kekosongan non-individu dipertahankan</td>
                    <td class="p-3.5 font-mono">Usia kosong: {{ number_format($cleanProfile['null_usia'], 0, ',', '.') }} &bull; JK kosong: {{ number_format($cleanProfile['null_jk'], 0, ',', '.') }}</td>
                    <td class="p-3.5">Menunggu tidak mengisi profil organisasi/kelompok</td>
                </tr>
                <tr>
                    <td class="p-3.5 font-semibold">Kerugian_Rp &amp; Outlier</td>
                    <td class="p-3.5">95 negatif/kosong dibersihkan; 80 outlier ekstrem ditandai</td>
                    <td class="p-3.5 font-mono">Kosong: {{ number_format($cleanProfile['null_kerugian'], 0, ',', '.') }} &bull; Outlier=1: {{ number_format($cleanProfile['outlier_kerugian'], 0, ',', '.') }}</td>
                    <td class="p-3.5">Dapat ditoggle pada panel F-ADM-11</td>
                </tr>
                <tr>
                    <td class="p-3.5 font-semibold">Rekam Pengisian Eksternal (Ada_Nilai_Diisi)</td>
                    <td class="p-3.5">Pengisian kategori/nilai pada proses bersih eksternal</td>
                    <td class="p-3.5 font-mono font-bold text-indigo-700">{{ number_format($cleanProfile['ada_nilai_diisi'], 0, ',', '.') }} baris berpenanda Ada_Nilai_Diisi = 1</td>
                    <td class="p-3.5">Tersimpan permanen di tabel bersih</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
