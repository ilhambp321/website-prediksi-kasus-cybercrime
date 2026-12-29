@extends('layouts.admin')
@section('title', 'Pemantauan Kesiapan Data TRAIN/TEST (F-ADM-33)')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kesiapan Training &amp; Testing &bull; F-ADM-33</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-800">MODE BACA SAJA (READ-ONLY)</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Pemantauan Kesiapan Data Training &amp; Testing</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Visibilitas kelayakan dataset bersih &amp; agregat untuk eksperimen Analis. Admin tidak mengubah rasio split, cut-off, fitur, target, ataupun menjalankan training/testing.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.integritas-manifest') }}" class="px-3.5 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold">
                Pemeriksaan Manifest Split (F-ADM-34) &rarr;
            </a>
            <a href="{{ route('admin.kesiapan-data.export') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                Ekspor Ringkasan CSV
            </a>
        </div>
    </div>

    {{-- Aturan Metodologis Bersama Banner --}}
    <div class="bg-slate-900 text-slate-100 rounded-2xl p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-400">Rantai Artefak Wajib &amp; Batas Kewenangan Admin</div>
                <div class="text-sm font-bold text-white">Satu Sumber Dataset MENTAH &rarr; BERSIH Disetujui &rarr; Agregat &rarr; Fitur &rarr; Manifest Split Kronologis &rarr; Model Analis</div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[11px] font-semibold">
                Tanpa Duplikasi File Mentah TRAIN/TEST
            </span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-6 gap-2.5 text-xs">
                    <div class="p-3 rounded-xl bg-slate-800 border border-slate-700">
                <div class="text-[10px] uppercase text-slate-400 font-bold">1. CSV Bersih</div>
                <div class="font-bold text-white mt-0.5">{{ $activeDataset?->versi ?? '-' }}</div>
                <div class="text-[11px] text-emerald-300">{{ number_format($activeDataset?->baris_clean ?? 0, 0, ',', '.') }} baris (15 kolom)</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-800 border {{ ($activeDataset?->status === 'Disetujui') ? 'border-emerald-500/50' : 'border-amber-500/60' }}">
                <div class="text-[10px] uppercase text-slate-400 font-bold">2. Dataset BERSIH</div>
                <div class="font-bold mt-0.5 {{ ($activeDataset?->status === 'Disetujui') ? 'text-emerald-300' : 'text-amber-300' }}">
                    {{ $activeDataset?->status ?? 'DRAFT' }}
                </div>
                <div class="text-[11px] text-slate-300">{{ number_format($activeDataset?->baris_clean ?? 0, 0, ',', '.') }} baris CLEAN</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-800 border {{ ($selisihAgregat === 0 && $totalClean > 0) ? 'border-emerald-500/50' : 'border-amber-500/60' }}">
                <div class="text-[10px] uppercase text-slate-400 font-bold">3. Agregat Time Series</div>
                <div class="font-bold mt-0.5 {{ ($selisihAgregat === 0 && $totalClean > 0) ? 'text-emerald-300' : 'text-amber-300' }}">
                    {{ ($selisihAgregat === 0 && $totalClean > 0) ? 'SIAP DIGUNAKAN' : 'Perlu Rekonsiliasi' }}
                </div>
                <div class="text-[11px] text-slate-300">Selisih: {{ number_format($selisihAgregat, 0, ',', '.') }} baris</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-800 border border-slate-700">
                <div class="text-[10px] uppercase text-slate-400 font-bold">4. Dataset Fitur</div>
                <div class="font-bold text-indigo-300 mt-0.5">FTR-BULANAN-V3</div>
                <div class="text-[11px] text-slate-400">Dikelola Analis (Metadata)</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-800 border border-slate-700">
                <div class="text-[10px] uppercase text-slate-400 font-bold">5. Manifest TRAIN/TEST</div>
                <div class="font-bold text-sky-300 mt-0.5">{{ $splits->count() }} Manifest Split</div>
                <div class="text-[11px] text-slate-400">Kronologis 70:30 / Baca Saja</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-800 border border-slate-700">
                <div class="text-[10px] uppercase text-slate-400 font-bold">6. Model Analis</div>
                <div class="font-bold text-white mt-0.5">{{ $models->where('status', 'AKTIF')->first()?->kode ?? 'MDL-RF-04' }}</div>
                <div class="text-[11px] text-slate-400">{{ $models->count() }} model (Monitoring)</div>
            </div>
        </div>
    </div>

    {{-- Chart Pembagian Kronologis (Dari Data Seeded Bulanan) & Panel Isu Sumber --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between"
             x-data="readinessChronologyChart({{ json_encode($monthlyTimeline) }})"
             x-init="init()">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Visualisasi Pembagian Kronologis Observasi Bulanan (Eksperimental &bull; Read-Only)</h2>
                        <p class="text-xs text-slate-500">
                            Basis: 36 bulan <code>clean_cybercrime_reports</code> (2023-01 s.d. 2025-12) &bull; 3 bulan awal Konteks Lag (Lag 1..3) &rarr; 23 bulan TRAIN (70%) &rarr; 10 bulan TEST (30%).
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3 text-[11px] font-semibold mb-3">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-400 inline-block"></span> Konteks Lag (3 Bln: 2023-01&ndash;2023-03)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-indigo-600 inline-block"></span> Subset TRAIN 70% (23 Bln: 2023-04&ndash;2025-02)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-600 inline-block"></span> Subset TEST 30% (10 Bln: 2025-03&ndash;2025-12)</span>
                </div>
                <div class="relative w-full" style="height: 280px;">
                    <canvas x-ref="chronologyCanvas"></canvas>
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-100 text-[11px] text-slate-500 flex flex-wrap justify-between gap-2">
                <span>Metode Split: <strong>Wajib Kronologis (Tanpa Random Shuffle)</strong></span>
                <span>Kebijakan Fit: <strong>Scaler &amp; Imputasi Di-fit Hanya Pada TRAIN</strong></span>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Panel Isu Sumber &amp; Prasyarat Kelayakan</h2>
                <p class="text-xs text-slate-500 mb-3">Pemeriksaan otomatis kesiapan sumber data sebelum digunakan dalam eksperimen Analis.</p>
                <div class="space-y-2.5">
                    @foreach ($sourceIssues as $isu)
                        @php $ok = in_array($isu['status'], ['Aman', 'SIAP DIGUNAKAN']); @endphp
                        <a href="{{ $isu['route'] }}" class="block p-3 rounded-xl border transition {{ $ok ? 'bg-slate-50 border-slate-200 hover:bg-slate-100' : 'bg-amber-50/70 border-amber-200 hover:bg-amber-100/70' }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900">{{ $isu['kategori'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ok ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-200 text-amber-900' }}">
                                    {{ $isu['status'] }} ({{ $isu['jumlah'] }})
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-1">{{ $isu['detail'] }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar Eksperimen / Manifest Split (Read-Only) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm text-slate-900">Daftar Manifest Split TRAIN/TEST Analis (Read-Only)</h2>
                <p class="text-xs text-slate-500">Menampilkan metadata manifest pembagian data milik Analis. Tombol ubah rasio/cut-off/fitur dinonaktifkan sesuai hak akses Admin.</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 text-[11px] font-bold">Total: {{ $splits->count() }} Manifest</span>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Split ID &amp; Versi</th>
                    <th class="p-3.5">Analis</th>
                    <th class="p-3.5">Sumber CLEAN &amp; Agregat</th>
                    <th class="p-3.5">Rasio &amp; Cut-Off</th>
                    <th class="p-3.5">Jumlah TRAIN / TEST</th>
                    <th class="p-3.5">Status Validasi</th>
                    <th class="p-3.5 text-right">Aksi Read-Only</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($splits as $sp)
                    @php
                        $badgeCls = match($sp->status) {
                            'VALID' => 'bg-emerald-100 text-emerald-800',
                            'SUMBER KEDALUWARSA' => 'bg-slate-200 text-slate-700',
                            'TIDAK VALID' => 'bg-rose-100 text-rose-800',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5">
                            <div class="font-mono font-bold text-indigo-700">{{ $sp->split_id }}</div>
                            <div class="text-[11px] text-slate-500">{{ $sp->versi }} &bull; {{ $sp->granularitas }}</div>
                        </td>
                        <td class="p-3.5 font-semibold text-slate-800">{{ $sp->created_by }}</td>
                        <td class="p-3.5">
                            <div class="font-mono font-semibold text-slate-800">{{ $sp->dataset_clean_version }} ({{ $sp->datasetVersion?->status ?? '-' }})</div>
                            <div class="text-[11px] text-slate-500">{{ $sp->aggregate_id }} &rarr; {{ $sp->feature_dataset_id }}</div>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold">{{ $sp->split_ratio }}</span>
                            <div class="text-[11px] text-slate-500 mt-1">Cut-off: {{ $sp->cut_off_date?->format('d M Y') }}</div>
                        </td>
                        <td class="p-3.5 font-mono">
                            <div>TRAIN: <strong class="text-indigo-700">{{ number_format($sp->n_train, 0, ',', '.') }}</strong></div>
                            <div>TEST: <strong class="text-emerald-700">{{ number_format($sp->n_test, 0, ',', '.') }}</strong></div>
                            <div class="text-[10px] text-slate-400">Lag ctx: {{ $sp->n_context_lag }}</div>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ $badgeCls }}">{{ $sp->status }}</span>
                        </td>
                        <td class="p-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('admin.integritas-manifest', ['split' => $sp->split_id]) }}"
                               class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs">
                                Periksa Integritas &rarr;
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Form Eskalasi Ketidaksesuaian --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900">Eskalasi Ketidaksesuaian Sumber atau Manifest ke Analis</h2>
        <p class="text-xs text-slate-500 mb-3">Jika ditemukan ketidaksesuaian versi sumber, celah hari kosong, atau manifest kedaluwarsa, kirim notifikasi eskalasi resmi (tercatat permanen di Audit Log).</p>
        <form method="POST" action="{{ route('admin.kesiapan-data.eskalasi') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Objek / Manifest Terkait</label>
                <select name="objek" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-semibold bg-white">
                    @foreach ($splits as $sp)
                        <option value="{{ $sp->split_id }} ({{ $sp->dataset_clean_version }})">{{ $sp->split_id }} &mdash; {{ $sp->dataset_clean_version }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">Deskripsi Ketidaksesuaian / Arahan Teknis Data</label>
                <input type="text" name="alasan" required placeholder="Misal: Sumber v3.2 masih Draft atau cek celah hari Feb 2025 sebelum split final..."
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-sm">
                    Kirim Eskalasi (Audit)
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function readinessChronologyChart(timelineInput) {
        const raw = JSON.parse(JSON.stringify(timelineInput || []));
        let chart = null;

        return {
            init() {
                this.$nextTick(() => this.render());
            },
            render() {
                if (!window.Chart) {
                    setTimeout(() => this.render(), 120);
                    return;
                }
                const canvas = this.$refs.chronologyCanvas;
                if (!canvas) return;
                if (chart) {
                    chart.destroy();
                    chart = null;
                }

                const labels = raw.map(r => r.ym);
                const values = raw.map(r => Number(r.total || 0));
                const colors = raw.map(r => {
                    if (r.phase.includes('TRAIN')) return '#4f46e5';
                    if (r.phase.includes('TEST')) return '#059669';
                    return '#94a3b8';
                });

                chart = new window.Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Jumlah Laporan Bulanan (Tanggal_Lapor)',
                            data: values,
                            backgroundColor: colors,
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    afterLabel: (ctx) => {
                                        const item = raw[ctx.dataIndex];
                                        return item ? ('Fase: ' + item.phase) : '';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { ticks: { maxRotation: 45, minRotation: 45, font: { size: 10 } }, grid: { display: false } },
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        };
    }
</script>
@endpush
@endsection
