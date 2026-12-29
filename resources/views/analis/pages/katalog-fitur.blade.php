@extends('layouts.analis')
@section('title', 'Katalog Dataset Fitur & Versi Eksperimen (FT-N-22)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Eksplorasi &amp; Fitur &bull; FT-N-22</span>
        <h1 class="text-2xl font-bold text-slate-900">Katalog Dataset Fitur &amp; Versi Eksperimen</h1>
            <p class="text-xs text-slate-500">Menyediakan dataset <em>supervised learning</em>: <strong>Mingguan</strong> (Lag 1&ndash;4 &amp; Rolling 4) dan <strong>Bulanan Eksperimental</strong> (Lag 1&ndash;3 &amp; Rolling 3; Lag 12 dihapus agar observasi tidak berkurang tajam).</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <span class="px-3 py-1.5 rounded-xl bg-slate-800 text-white font-semibold">Agregat Admin: {{ $reconcileStatus }}</span>
            <a href="{{ route('analis.pembagian-data') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                Lanjut Pembagian TRAIN/TEST (FT-N-23) &rarr;
            </a>
        </div>
    </div>

    {{-- Form Buat Versi Fitur Baru --}}
    <form method="POST" action="{{ route('analis.katalog-fitur.store') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 md:grid-cols-5 gap-3 items-end text-xs">
        @csrf
        <div class="md:col-span-2">
            <label class="block font-bold text-slate-700 mb-1">Nama Versi Dataset Fitur Baru</label>
            <input type="text" name="nama" required placeholder="Misal: Matriks Fitur Bulanan Eksperimen Q1"
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl">
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Granularitas</label>
            <select name="granularitas" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-semibold bg-white">
                <option value="Bulanan">Bulanan (36 Periode &bull; Lag 3)</option>
                <option value="Mingguan">Mingguan (~152 Minggu Utuh &bull; Lag 4)</option>
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-700 mb-1">Target &amp; Konteks Lag</label>
            <input type="hidden" name="target" value="case_count (Tanggal_Lapor)">
            <input type="number" name="n_context_lag" value="3" min="1" max="6" required class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono">
        </div>
        <div>
            <button type="submit" class="w-full px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                + Buat Versi Fitur
            </button>
        </div>
    </form>

    {{-- Tabel Katalog Versi Fitur --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Daftar Versi Dataset Fitur (Lineage: RAW &rarr; CLEAN &rarr; Aggregate &rarr; Feature)</h2>
            <span class="text-xs text-slate-500">Versi dipakai eksperimen tidak pernah ditimpa</span>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3">ID &amp; Versi</th>
                    <th class="p-3">Sumber CLEAN &amp; Agregat</th>
                    <th class="p-3">Target &amp; Granularitas</th>
                    <th class="p-3">Observasi / Konteks Lag / Fitur</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($features as $f)
                    @php
                        $stBadge = match($f->status) {
                            'USED', 'READY_TO_SPLIT' => 'bg-emerald-100 text-emerald-800',
                            'VALIDATED' => 'bg-indigo-100 text-indigo-800',
                            'SUPERSEDED', 'INVALID' => 'bg-slate-200 text-slate-700',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <tr class="{{ $selectedFeature && $selectedFeature->id === $f->id ? 'bg-indigo-50/40' : 'hover:bg-slate-50' }}">
                        <td class="p-3">
                            <a href="{{ route('analis.katalog-fitur', ['feature' => $f->feature_id]) }}" class="font-mono font-bold text-indigo-700 hover:underline">{{ $f->feature_id }} ({{ $f->versi }})</a>
                            <div class="font-semibold text-slate-900">{{ $f->nama }}</div>
                            <div class="text-[11px] text-slate-400">Oleh: {{ $f->pembuat }} &bull; {{ $f->waktu_buat }}</div>
                        </td>
                        <td class="p-3 font-mono text-[11px]">
                            CLEAN: <strong>{{ $f->dataset_clean_version }}</strong><br>
                            AGG: <span class="text-indigo-700">{{ $f->aggregate_id }}</span>
                        </td>
                        <td class="p-3">
                            <div class="font-semibold text-slate-800">{{ $f->target }}</div>
                            <div class="text-[11px] text-slate-500">{{ $f->granularitas }} ({{ $f->rentang }})</div>
                        </td>
                        <td class="p-3 font-mono text-[11px]">
                            Total: <strong>{{ number_format($f->n_raw_periods, 0, ',', '.') }}</strong> |
                            Lag ctx: <strong>{{ $f->n_context_lag }}</strong><br>
                            Supervised: <strong class="text-emerald-700">{{ number_format($f->n_supervised, 0, ',', '.') }}</strong> ({{ $f->n_features }} fitur)
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $stBadge }}">{{ $f->status }}</span>
                        </td>
                        <td class="p-3 text-right">
                            <div class="inline-flex gap-1.5">
                                @if ($f->status === 'DRAFT' || $f->status === 'VALIDATED')
                                    <form method="POST" action="{{ route('analis.katalog-fitur.validate', $f) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Validasi Skema</button>
                                    </form>
                                @endif
                                <a href="{{ route('analis.pembagian-data', ['feature' => $f->feature_id]) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white font-semibold">Split 70:30</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($selectedFeature)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 text-xs">
            {{-- Data Dictionary Fitur --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
                <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">
                    Data Dictionary Fitur: <span class="font-mono text-indigo-700">{{ $selectedFeature->feature_id }}</span>
                </div>
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase">
                            <th class="p-2.5">Nama Fitur</th>
                            <th class="p-2.5">Tipe</th>
                            <th class="p-2.5">Sumber &amp; Rumus</th>
                            <th class="p-2.5">Lag / Aman</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($selectedFeature->feature_list_json ?? [] as $fd)
                            <tr>
                                <td class="p-2.5 font-mono font-bold text-slate-900">{{ $fd['nama'] }}</td>
                                <td class="p-2.5 text-slate-600">{{ $fd['tipe'] }}</td>
                                <td class="p-2.5">
                                    <div class="font-mono text-[11px] text-indigo-700">{{ $fd['rumus'] }}</div>
                                    <div class="text-[10px] text-slate-400">Sumber: {{ $fd['sumber'] }} ({{ $fd['satuan'] }})</div>
                                </td>
                                <td class="p-2.5">
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ $fd['lag'] }} &bull; Tersedia</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pratinjau Matriks Supervised Nyata dari Data Dummy --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
                <div class="p-4 border-b border-slate-200 bg-slate-50">
                    <div class="font-bold text-sm text-slate-900">Pratinjau 33 Baris Supervised (Tanpa 3 Bulan Lag Awal)</div>
                    <div class="text-[11px] text-slate-500">Dihitung langsung dari <code>clean_cybercrime_reports</code></div>
                </div>
                <table class="w-full text-left border-collapse font-mono text-[11px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
                            <th class="p-2">Periode t</th>
                            <th class="p-2 text-right">Target (y_t)</th>
                            <th class="p-2 text-right">Lag_1</th>
                            <th class="p-2 text-right">Lag_3</th>
                            <th class="p-2 text-right">Roll3(shift)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach (array_slice($previewRows, 0, 8) as $pr)
                            <tr>
                                <td class="p-2 font-bold text-slate-800">{{ $pr['periode'] }}</td>
                                <td class="p-2 text-right font-bold text-indigo-700">{{ $pr['target'] }}</td>
                                <td class="p-2 text-right">{{ $pr['lag_1'] }}</td>
                                <td class="p-2 text-right">{{ $pr['lag_3'] }}</td>
                                <td class="p-2 text-right text-emerald-700">{{ $pr['rolling_3_shift'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
