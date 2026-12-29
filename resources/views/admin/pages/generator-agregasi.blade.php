@extends('layouts.admin')
@section('title', 'Generator Agregasi (F-ADM-18)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Agregasi &amp; Ekspor &bull; F-ADM-18</span>
        <h1 class="text-2xl font-bold text-slate-900">Generator Agregasi Time Series (Dasar: Tanggal_Lapor)</h1>
        <p class="text-xs text-slate-500">Hanya dataset berstatus <strong>Disetujui</strong> yang diizinkan. Kalender seri direindeks penuh sesuai kebijakan hari kosong (F-ADM-16).</p>
    </div>

    @if ($datasets->where('status', '!=', 'Disetujui')->count() > 0)
        @php $draftDs = $datasets->firstWhere('status', '!=', 'Disetujui'); @endphp
        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center justify-between gap-2">
            <span>Dataset versi <strong>{{ $draftDs->versi }}</strong> masih berstatus <strong>{{ $draftDs->status }}</strong> sehingga terkunci dari pilihan agregasi.</span>
            <a href="{{ route('admin.approval') }}" class="px-3 py-1 rounded-lg bg-amber-600 text-white font-semibold shrink-0">Ke Persetujuan &rarr;</a>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.generator-agregasi.run') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block font-bold text-slate-700 mb-1">1. Pilih Dataset (Hanya Status Disetujui)</label>
                <select name="dataset_version_id" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    @foreach ($datasets as $ds)
                        <option value="{{ $ds->id }}" @disabled($ds->status !== 'Disetujui') @selected($ds->status === 'Disetujui')>
                            {{ $ds->versi }} &mdash; [{{ $ds->status }}] {{ $ds->status !== 'Disetujui' ? '(Terkunci)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">2. Granularitas Time Series</label>
                <select name="granularitas" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    <option value="Bulanan" selected>Bulanan (Default Pemodelan Utama)</option>
                    <option value="Mingguan (Senin-Minggu)">Mingguan (Senin-Minggu)</option>
                    <option value="Harian">Harian</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">3. Dimensi Agregasi</label>
                <select name="dimensi" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    <option value="Total">Total (Nasional)</option>
                    <option value="Jenis_Kejahatan">Jenis_Kejahatan</option>
                    <option value="Wilayah">Wilayah</option>
                    <option value="Platform">Platform</option>
                    <option value="Sumber_Laporan">Sumber_Laporan</option>
                    <option value="Jenis_Korban">Jenis_Korban</option>
                </select>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
            <div class="font-bold text-slate-800">Metadata, Target Utama &amp; Penanda yang Dihasilkan Otomatis (Revisi Terpadu F-ADM-18):</div>
            <div class="text-[11px] text-slate-600">
                Target utama: <code>case_count</code> (dasar <code>Tanggal_Lapor</code>) &bull; Data terakhir: <code>{{ $lastActualFormatted ?? '-' }}</code> &bull; Checksum sumber: <code class="font-mono">{{ $activeDataset?->checksum ?? '-' }}</code> &bull; Kebijakan gap: mengikuti keputusan <code>hari_tanpa_data</code> (F-ADM-16).
            </div>
            <div class="flex flex-wrap gap-2 font-mono text-[11px]">
                @foreach (['case_count (jumlah_kasus)', 'total_kerugian (Rp)', 'rata_rata_kerugian', 'median_kerugian', 'korban_individu', 'korban_perusahaan', 'korban_instansi', 'jumlah_per_status_kasus', 'hari_tanpa_data'] as $col)
                    <span class="px-2.5 py-1 rounded bg-white border border-slate-300 text-indigo-700">{{ $col }}</span>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" @disabled($approvedDatasets->isEmpty())
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white font-bold shadow">
                Jalankan Generator Agregasi &amp; Kirim ke Analis
            </button>
        </div>
    </form>
</div>
@endsection
