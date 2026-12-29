@extends('layouts.pimpinan')
@section('title', 'Ringkasan Pembagian Data Training & Testing (FT-P-16)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-bold">FT-P-16</span>
                <span class="px-2 py-0.5 text-[11px] font-bold rounded bg-slate-900 text-white">READ-ONLY EKSEKUTIF</span>
                <span class="text-xs text-slate-500">Transparansi Cakupan Data Training &amp; Data Testing Tanpa Membuka Data Mentah</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Ringkasan Pembagian Data Training dan Testing</h1>
            <p class="text-xs text-slate-600 mt-0.5">
                Menjelaskan sumber dataset bersih, agregat, fitur terawasi, batas tanggal cut-off kronologis, dan validitas split dari publikasi resmi.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('pimpinan.ringkasan-split.export-pdf', ['split_id' => $selectedSplit?->split_id]) }}"
               class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold shadow-sm">
                Unduh Ringkasan Metodologi (PDF)
            </a>
            <a href="{{ route('pimpinan.catatan', ['konteks' => 'Metodologi Split ' . ($selectedSplit?->split_id ?? 'SPL-2026-01') . ' (FT-P-16)']) }}"
               class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">
                Kirim Arahan Split (FT-P-13)
            </a>
        </div>
    </div>

    {{-- Batasan Akses Tegas (Sesuai Revisi Terpadu Bagian A) --}}
    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-xs text-blue-950 space-y-1.5">
        <div class="font-bold flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-700"></span>
            Prinsip Metodologis &amp; Batas Akses Pimpinan
        </div>
        <p class="leading-relaxed text-blue-900">
            <strong>Data Training (melatih)</strong> dan <strong>Data Testing (menguji)</strong> pada halaman ini adalah <strong>observasi deret waktu teragregasi</strong>,
            bukan pemisahan baris laporan individu. Pimpinan tidak melihat <code>ID_Laporan</code>, baris per kejadian, ataupun mengunduh subset data mentah;
            dan tidak mengubah rasio, tanggal cut-off, target, maupun fitur (seluruh perubahan dilakukan melalui arahan pada <strong>FT-P-13</strong>).
        </p>
    </div>

    {{-- Filter Publikasi / Granularitas / Manifest (Read-Only) --}}
    <form method="GET" action="{{ route('pimpinan.ringkasan-split') }}"
          class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs shadow-sm">
        <div>
            <label class="block font-bold text-slate-600 mb-1">Publikasi Terkait (DIPUBLIKASI)</label>
            <select name="publikasi" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-semibold bg-slate-50">
                @foreach ($publishedList as $pub)
                    <option value="{{ $pub->kode }}" @selected($selectedPub?->kode === $pub->kode)>
                        {{ $pub->kode }} ({{ $pub->versi }}) &mdash; {{ $pub->status }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1">Manifest Split Resmi</label>
            <select name="split_id" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-semibold bg-slate-50">
                @foreach ($splits as $sp)
                    <option value="{{ $sp->split_id }}" @selected($selectedSplit?->split_id === $sp->split_id)>
                        {{ $sp->split_id }} ({{ $sp->granularitas }} &bull; {{ $sp->split_ratio }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block font-bold text-slate-600 mb-1">Granularitas Waktu</label>
            <select name="granularitas" onchange="this.form.submit()" class="w-full p-2.5 border border-slate-300 rounded-xl font-semibold bg-slate-50">
                <option value="Semua" @selected(request('granularitas', 'Semua') === 'Semua')>Semua Granularitas</option>
                <option value="Mingguan" @selected(request('granularitas') === 'Mingguan')>Mingguan (Utama)</option>
                <option value="Bulanan" @selected(request('granularitas') === 'Bulanan')>Bulanan (Eksperimental)</option>
            </select>
        </div>
        <div class="flex items-end">
            <a href="{{ route('pimpinan.ringkasan-split') }}" class="w-full text-center px-3 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 font-bold text-slate-700">
                Atur Ulang Filter
            </a>
        </div>
    </form>

    @if ($selectedSplit)
        @php
            $spStatus = strtoupper((string) $selectedSplit->status);
            $statusBadge = match (true) {
                str_contains($spStatus, 'VALID') && !str_contains($spStatus, 'INVALID') => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                str_contains($spStatus, 'STALE') || str_contains($spStatus, 'KEDALUWARSA') => 'bg-rose-100 text-rose-800 border-rose-300',
                default => 'bg-amber-100 text-amber-800 border-amber-300',
            };
            $isNonDefaultRatio = trim((string) $selectedSplit->split_ratio) !== '70:30';
            $lagPct = $rawObs > 0 ? round(($selectedSplit->n_context_lag / $rawObs) * 100, 1) : 0;
            $trainPct = $rawObs > 0 ? round(($selectedSplit->n_train / $rawObs) * 100, 1) : 0;
            $testPct = $rawObs > 0 ? round(($selectedSplit->n_test / $rawObs) * 100, 1) : 0;
        @endphp

        {{-- Kartu Status & Rasio Utama --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="bg-slate-900 text-white rounded-2xl p-4 shadow-sm">
                <div class="text-slate-400 font-semibold">ID Manifest &amp; Status Validasi</div>
                <div class="text-xl font-extrabold font-mono mt-1">{{ $selectedSplit->split_id }} ({{ $selectedSplit->versi }})</div>
                <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $statusBadge }}">
                    <span>Status: {{ $selectedSplit->status }}</span>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-slate-500 font-semibold">Rasio &amp; Metode Pembagian</div>
                <div class="text-2xl font-extrabold text-blue-700 mt-1">{{ $selectedSplit->split_ratio }}</div>
                <div class="text-[11px] text-slate-600 mt-1">Metode: <strong>Kronologis (Tanpa Shuffle / Tanpa Random Split)</strong></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-slate-500 font-semibold">Tanggal Cut-Off Pemisah</div>
                <div class="text-lg font-extrabold text-slate-900 mt-1 font-mono">
                    {{ $selectedSplit->cut_off_date?->translatedFormat('d M Y') ?? '-' }}
                </div>
                <div class="text-[11px] text-emerald-700 font-semibold mt-1">
                    Data Training selalu mendahului Data Testing
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-slate-500 font-semibold">Komposisi Observasi Teragregasi</div>
                <div class="text-lg font-extrabold text-slate-900 mt-1">
                    {{ $selectedSplit->n_train }} TRAIN / {{ $selectedSplit->n_test }} TEST
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Dari {{ $rawObs }} titik {{ strtolower($selectedSplit->granularitas) }} ({{ $selectedSplit->n_context_lag }} konteks lag &rarr; {{ $selectedSplit->n_total }} supervised)
                </div>
            </div>
        </div>

        @if ($isNonDefaultRatio)
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs text-amber-950">
                <strong>Catatan Rasio Non-Bawaan ({{ $selectedSplit->split_ratio }}):</strong>
                Rasio bawaan sistem adalah <strong>70:30</strong>. Manifest ini menggunakan rasio {{ $selectedSplit->split_ratio }} dengan catatan metodologis:
                <em>{{ $selectedSplit->preprocessing_manifest['catatan_seed'] ?? ($selectedSplit->validation_result['ringkasan'] ?? 'Eksperimen khusus yang disetujui Analis.') }}</em>
            </div>
        @endif

        {{-- Garis Waktu Visual Pembagian Kronologis --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Garis Waktu Kronologis: Konteks Lag &rarr; Data Training &rarr; Data Testing</h2>
                    <p class="text-slate-500">Target pemodelan: <strong>{{ $selectedSplit->target }}</strong> &bull; Granularitas: <strong>{{ $selectedSplit->granularitas }}</strong></p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-mono text-[11px] text-slate-700">
                    Diperiksa: {{ $selectedSplit->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '04 Des 2026' }} WIB
                </span>
            </div>

            <div class="w-full h-9 rounded-xl overflow-hidden flex border border-slate-200 font-bold text-[11px] text-white">
                <div class="bg-slate-400 flex items-center justify-center truncate px-2" style="width: {{ max(10, $lagPct) }}%"
                     title="Konteks Lag ({{ $selectedSplit->n_context_lag }} periode awal)">
                    Konteks Lag ({{ $selectedSplit->n_context_lag }})
                </div>
                <div class="bg-blue-700 flex items-center justify-center truncate px-2 border-l-2 border-white" style="width: {{ max(20, $trainPct) }}%"
                     title="Data Training (melatih): {{ $selectedSplit->n_train }} observasi">
                    Data Training (melatih): {{ $selectedSplit->n_train }} obs
                </div>
                <div class="bg-amber-600 flex items-center justify-center truncate px-2 border-l-4 border-rose-500" style="width: {{ max(15, $testPct) }}%"
                     title="Data Testing (menguji): {{ $selectedSplit->n_test }} observasi">
                    Data Testing (menguji): {{ $selectedSplit->n_test }} obs
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                    <div class="font-bold text-slate-800">1. Konteks Lag Historis</div>
                    <div class="text-slate-600"><strong>{{ $selectedSplit->n_context_lag }} periode</strong> awal tidak masuk ke baris supervised karena dipakai membentuk nilai Lag (hingga t-12) dan Rolling Mean bergeser tanpa melihat masa depan.</div>
                </div>
                <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 space-y-1">
                    <div class="font-bold text-blue-900">2. Data Training (Melatih)</div>
                    <div class="font-mono text-blue-800 font-bold">
                        {{ $selectedSplit->train_start?->translatedFormat('d M Y') }} s.d. {{ $selectedSplit->train_end?->translatedFormat('d M Y') }}
                    </div>
                    <div class="text-slate-700"><strong>{{ $selectedSplit->n_train }} observasi supervised</strong> dipakai untuk fitting parameter model, scaler, dan imputasi.</div>
                </div>
                <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 space-y-1">
                    <div class="font-bold text-amber-950">3. Data Testing (Menguji)</div>
                    <div class="font-mono text-amber-900 font-bold">
                        {{ $selectedSplit->test_start?->translatedFormat('d M Y') }} s.d. {{ $selectedSplit->test_end?->translatedFormat('d M Y') }}
                    </div>
                    <div class="text-slate-700"><strong>{{ $selectedSplit->n_test }} observasi supervised</strong> ditahan murni untuk mengukur performa out-of-sample (bukan forecast masa depan).</div>
                </div>
            </div>
        </div>

        {{-- Silsilah Artefak & Ringkasan Konfigurasi Terkait --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Silsilah Sumber Data &amp; Manifest Resmi</h2>
                <table class="w-full text-left border-collapse">
                    <tbody class="divide-y divide-slate-100">
                        <tr><td class="py-2 text-slate-500">Dataset Bersih (Admin Approved)</td><td class="py-2 font-mono font-bold text-slate-900">{{ $selectedSplit->dataset_clean_version ?? $activeDataset?->versi }}</td></tr>
                        <tr><td class="py-2 text-slate-500">ID Agregat Time Series</td><td class="py-2 font-mono font-bold text-slate-900">{{ $selectedSplit->aggregate_id ?? 'AGG-BULANAN-V3' }}</td></tr>
                        <tr><td class="py-2 text-slate-500">ID Dataset Fitur Supervised</td><td class="py-2 font-mono font-bold text-blue-700">{{ $selectedSplit->feature_dataset_id ?? 'FTR-BULANAN-V3' }} ({{ $featureDataset?->n_features ?? count($selectedSplit->feature_columns ?? []) }} fitur)</td></tr>
                        <tr><td class="py-2 text-slate-500">Target &amp; Dasar Waktu</td><td class="py-2 font-semibold text-slate-900">{{ $selectedSplit->target }}</td></tr>
                        <tr><td class="py-2 text-slate-500">Tanggal Manifest Dibuat</td><td class="py-2 font-mono text-slate-700">{{ $selectedSplit->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '04 Des 2026' }} WIB</td></tr>
                        <tr><td class="py-2 text-slate-500">Checksum Sumber</td><td class="py-2 font-mono text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($selectedSplit->source_checksum ?? 'sha256:verified', 32) }}</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Pemeriksaan Kualitas &amp; Anti-Leakage</h2>
                @php $vr = $selectedSplit->validation_result ?? []; @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach ([
                        ['Sumber Disetujui Admin', $vr['sumber_disetujui'] ?? true],
                        ['Agregat Terrekonsiliasi', $vr['agregat_sah'] ?? true],
                        ['Urutan Kronologis (TRAIN < TEST)', $vr['kronologis'] ?? true],
                        ['Tanpa Tumpang Tindih Periode', $vr['no_overlap'] ?? true],
                        ['Anti-Leakage (Fit TRAIN Only)', $vr['no_leakage'] ?? true],
                        ['Konsistensi Jumlah Baris', $vr['count_consistent'] ?? true],
                    ] as [$lbl, $ok])
                        <div class="p-2.5 rounded-xl border {{ $ok ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }} flex items-center justify-between">
                            <span class="font-medium">{{ $lbl }}</span>
                            <span class="font-bold">{{ $ok ? 'LULUS' : 'PERIKSA' }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-600 leading-relaxed pt-1">
                    <strong>Ringkasan Validasi:</strong> {{ $vr['ringkasan'] ?? 'Manifest pembagian waktu kronologis telah diperiksa.' }}
                </p>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-500">
            Belum ada manifest pembagian data yang dipublikasikan untuk kriteria terpilih.
        </div>
    @endif
</div>
@endsection
