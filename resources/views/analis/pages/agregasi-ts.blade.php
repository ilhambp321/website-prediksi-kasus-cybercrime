@extends('layouts.analis')
@section('title', 'Agregasi Time Series (FT-N-07)')

@section('content')
<div class="space-y-6">
        <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengelolaan Data &bull; FT-N-07</span>
        <h1 class="text-2xl font-bold text-slate-900">Agregasi Time Series (Dasar: Tanggal_Lapor)</h1>
        <p class="text-xs text-slate-500">Pemodelan ML berfokus pada <strong>Mingguan</strong> (~152 minggu utuh) dan <strong>Bulanan</strong> (36 bulan, Eksperimental). <strong>Harian</strong> untuk eksplorasi (memuat 10 hari tanpa data), <strong>Tahunan</strong> untuk statistik deskriptif &amp; Skenario Proyeksi, dan <code>Kerugian_Rp</code> bersifat deskriptif saja.</p>
    </div>

    <form method="GET" action="{{ route('analis.agregasi-ts') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div>
            <label class="block font-bold text-slate-700 mb-1">Granularitas Runtun Waktu</label>
            <select name="granularitas" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                <option value="Mingguan" @selected($granularitas === 'Mingguan')>Mingguan (Senin&ndash;Minggu &mdash; ~156 titik)</option>
                <option value="Bulanan" @selected($granularitas === 'Bulanan')>Bulanan (Bawaan &mdash; 36 titik)</option>
                <option value="Tahunan" @selected($granularitas === 'Tahunan')>Tahunan (Kalender &mdash; 3 titik)</option>
                <option value="Harian" @selected($granularitas === 'Harian')>Harian (Alternatif &mdash; 1.096 titik)</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Target Prediksi</label>
            <select name="target" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                @foreach (['Total Kasus', 'Jumlah Kasus per Jenis_Kejahatan', 'Jumlah Kasus per Wilayah', 'Total Kerugian_Rp per Periode'] as $opt)
                    <option value="{{ $opt }}" @selected($target === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Perlakuan Periode Kosong</label>
            <select name="perlakuan" onchange="this.form.submit()" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                @foreach (['Nol Sah (Dengan Penanda)', 'Interpolasi Linear', 'Tidak Dipakai dalam Pelatihan'] as $opt)
                    <option value="{{ $opt }}" @selected($perlakuan === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="p-4 rounded-xl {{ $granularitas === 'Tahunan' && $pointCount < 6 ? 'bg-amber-50 border-amber-300 text-amber-950' : 'bg-emerald-50 border-emerald-200 text-emerald-900' }} border text-xs flex flex-wrap items-center justify-between gap-3">
        <span>
            <strong>Validasi Agregasi &amp; Kecukupan ({{ $granularitas }}):</strong> Tersedia <strong>{{ number_format($pointCount, 0, ',', '.') }} titik observasi</strong>.
            Total agregat: <strong>{{ number_format($aggTotalCases ?? 0, 0, ',', '.') }}</strong> vs Total sumber: <strong>{{ number_format($sourceTotalCases ?? 0, 0, ',', '.') }}</strong>
            ({{ ($aggTotalCases ?? 0) === ($sourceTotalCases ?? 0) ? 'COCOK 100%' : 'Selisih' }}).
            @if ($granularitas === 'Tahunan' && $pointCount < 6)
                <span class="block mt-1 font-semibold">Catatan: Observasi tahunan &lt; 6 titik tidak memadai untuk split regresi 70:30 kuat; jangan membuat data tahunan sintetis.</span>
            @endif
        </span>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('analis.agregasi-ts.save') }}">
                @csrf
                <input type="hidden" name="granularitas" value="{{ $granularitas }}">
                <input type="hidden" name="target" value="{{ $target }}">
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Simpan Versi Time Series</button>
            </form>
            <a href="{{ route('analis.eda-ts') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold">Lanjut ke EDA &rarr;</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-700">12 Periode Terakhir (Hasil Agregasi Nyata Database)</div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3">Periode</th>
                    <th class="p-3">Jumlah Kasus</th>
                    <th class="p-3">Total Kerugian (Rp)</th>
                    <th class="p-3">Rata-rata Kerugian</th>
                    <th class="p-3">Proporsi Individu</th>
                    <th class="p-3">Platform Teratas</th>
                    <th class="p-3">Status Dominan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($previewRows as $m)
                    @php $avg = $m['kasus'] > 0 ? round($m['kerugian'] / $m['kasus']) : 0; @endphp
                    <tr>
                        <td class="p-3 font-bold text-slate-900">{{ $m['periode'] }}</td>
                        <td class="p-3 font-mono font-bold text-indigo-700">{{ number_format($m['kasus'], 0, ',', '.') }}</td>
                        <td class="p-3 font-mono">Rp {{ number_format($m['kerugian'], 0, ',', '.') }}</td>
                        <td class="p-3 font-mono">Rp {{ number_format($avg, 0, ',', '.') }}</td>
                        <td class="p-3">{{ $m['individu'] }}%</td>
                        <td class="p-3">{{ $m['platform'] }}</td>
                        <td class="p-3">{{ $m['status_dominan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
