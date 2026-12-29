@extends('layouts.admin')
@section('title', 'Kalender & Periode Data (F-ADM-16 / 3.7)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kalender &amp; Periode &bull; F-ADM-16 / Bagian 3.7</span>
        <h1 class="text-2xl font-bold text-slate-900">Kalender, 10 Hari Kosong &amp; Kecukupan Split 70:30</h1>
        <p class="text-xs text-slate-500">Cakupan 2023&ndash;2025 dengan deteksi 10 hari tanpa data (seperti <strong>12&ndash;15 Agustus 2024</strong> dan <strong>3&ndash;7 serta 9 Februari 2025</strong>) bertanda <code>hari_tanpa_data</code>, aturan minggu Senin&ndash;Minggu, serta kecukupan split Mingguan &amp; Bulanan.</p>
    </div>

    {{-- Ringkasan Cakupan Kalender & Aturan Waktu (3.7) --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Rentang Tanggal</div>
            <div class="font-mono font-bold text-slate-900 mt-1">{{ $periodStats['min_date'] ?? '-' }}<br>s.d. {{ $periodStats['max_date'] ?? '-' }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Hari Tercakup</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">{{ number_format($periodStats['days'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Periode kosong: {{ $periodStats['incomplete_periods'] ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Minggu Tercakup</div>
            <div class="text-xl font-extrabold text-indigo-700 mt-1">{{ number_format($periodStats['weeks'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Senin &ndash; Minggu</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Bulan Tercakup</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-1">{{ number_format($periodStats['months'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Januari &ndash; Desember</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Tahun Tercakup</div>
            <div class="text-xl font-extrabold text-amber-700 mt-1">{{ number_format($periodStats['years'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">Kalender Masehi</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-slate-500">Zona Waktu &amp; Aturan</div>
            <div class="font-bold text-slate-800 mt-1">{{ $periodStats['timezone'] }}</div>
            <div class="text-[10px] text-slate-500">{{ $periodStats['week_rule'] }}</div>
        </div>
    </div>

    {{-- Kesiapan Agregasi & Kecukupan Split 70:30 per Granularitas (3.7 & 7.2) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">
            Ringkasan Kesiapan Agregasi &amp; Kecukupan Observasi Split 70:30 (Mingguan, Bulanan, Tahunan)
        </div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr>
                    <th class="p-3.5">Granularitas</th>
                    <th class="p-3.5 text-right">Total Observasi</th>
                    <th class="p-3.5 text-right">Estimasi Train (70%)</th>
                    <th class="p-3.5 text-right">Estimasi Test (30%)</th>
                    <th class="p-3.5">Status Kelayakan</th>
                    <th class="p-3.5">Catatan Metodologis</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($splitSufficiency as $ss)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $ss['granularitas'] }}</td>
                        <td class="p-3.5 text-right font-mono font-bold">{{ $ss['titik'] }}</td>
                        <td class="p-3.5 text-right font-mono text-indigo-700 font-bold">{{ $ss['train_70'] }}</td>
                        <td class="p-3.5 text-right font-mono text-emerald-700 font-bold">{{ $ss['test_30'] }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] {{ str_contains($ss['status'], 'Memadai') && !str_contains($ss['status'], 'Tidak') ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $ss['status'] }}
                            </span>
                        </td>
                        <td class="p-3.5 text-slate-600">{{ $ss['catatan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-bold text-sm text-slate-900">Tampilan Kalender &mdash; {{ $startMonth->translatedFormat('F Y') }}</h3>
            <div class="flex items-center gap-3">
                <form method="GET" action="{{ route('admin.date-gaps') }}">
                    <select name="bulan" onchange="this.form.submit()" class="px-2.5 py-1 border border-slate-300 rounded-lg font-semibold">
                        @foreach ($availableMonths ?? ['2025-02', '2024-08'] as $ymOpt)
                            <option value="{{ $ymOpt }}" @selected($monthParam === $ymOpt)>{{ \Carbon\Carbon::parse($ymOpt . '-01')->translatedFormat('F Y') }}</option>
                        @endforeach
                    </select>
                </form>
                <div class="flex items-center gap-3 text-[11px]">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-300"></span> Ada Laporan</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-500"></span> Hari Tanpa Data (hari_tanpa_data)</span>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-7 sm:grid-cols-10 gap-1.5">
            @foreach ($calendarDays as $day)
                <div class="p-2 rounded-lg border text-center font-mono {{ $day['is_gap'] ? 'bg-rose-600 text-white border-rose-700 font-bold' : 'bg-emerald-50/70 border-emerald-200 text-slate-700' }}">
                    <div>{{ $day['label'] }}</div>
                    <div class="text-[10px] opacity-80">{{ $day['is_gap'] ? '0 (Celah)' : $day['count'] . ' kas' }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Rentang Tanggal Celah</th>
                    <th class="p-3.5">Panjang Celah</th>
                    <th class="p-3.5">Kategori Aturan</th>
                    <th class="p-3.5">Keputusan &amp; Penanda</th>
                    <th class="p-3.5 text-right">Tindakan Admin</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($dateGaps as $gap)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $gap->tanggal_awal->format('d M Y') }} s.d. {{ $gap->tanggal_akhir->format('d M Y') }}</td>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $gap->panjang_hari }} hari</td>
                        <td class="p-3.5">{{ $gap->kategori }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $gap->status === 'Ditetapkan' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $gap->keputusan }}
                            </span>
                        </td>
                        <td class="p-3.5 text-right">
                            @if ($gap->panjang_hari <= 2)
                                <form method="POST" action="{{ route('admin.date-gaps.decide', $gap) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="Nol Sah (hari_tanpa_data)">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold">Tetapkan Nol Sah</button>
                                </form>
                            @else
                                <div class="inline-flex gap-1.5">
                                    <form method="POST" action="{{ route('admin.date-gaps.decide', $gap) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="Interpolasi Linear (hari_tanpa_data)">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-semibold">Pilih Interpolasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.date-gaps.decide', $gap) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="Keluarkan dari Pelatihan (hari_tanpa_data)">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Keluarkan dari Pelatihan</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
