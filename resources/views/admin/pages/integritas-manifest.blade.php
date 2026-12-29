@extends('layouts.admin')
@section('title', 'Pemeriksaan Integritas Manifest Split (F-ADM-34)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kesiapan Training &amp; Testing &bull; F-ADM-34</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200 text-slate-800">CHECKLIST INTEGRITAS &amp; AUDIT</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Pemeriksaan Integritas Manifest Split</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Memastikan manifest split Analis merujuk sumber <strong>Disetujui</strong>, agregat terrekonsiliasi, kronologi benar (TRAIN &lt; TEST), serta kecocokan checksum SHA-256.
            </p>
        </div>

        @if ($selectedSplit)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.integritas-manifest.audit-proof', $selectedSplit) }}"
                   class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                    Unduh Bukti Audit Manifest (CSV)
                </a>
                <a href="{{ route('admin.kesiapan-data') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                    &larr; Kembali ke Kesiapan Data
                </a>
            </div>
        @endif
    </div>

    {{-- Selector Tabs Manifest --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($splits as $sp)
            @php
                $isSel = $selectedSplit && $selectedSplit->id === $sp->id;
                $stColor = match($sp->live_status ?? $sp->status) {
                    'VALID' => 'bg-emerald-100 text-emerald-800',
                    'SUMBER KEDALUWARSA' => 'bg-slate-200 text-slate-700',
                    'TIDAK VALID' => 'bg-rose-100 text-rose-800',
                    default => 'bg-amber-100 text-amber-800',
                };
            @endphp
            <a href="{{ route('admin.integritas-manifest', ['split' => $sp->split_id]) }}"
               class="px-3.5 py-2.5 rounded-xl border text-xs font-semibold flex items-center gap-2 transition {{ $isSel ? 'bg-slate-900 text-white border-slate-900 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                <span class="font-mono font-bold">{{ $sp->split_id }}</span>
                <span class="opacity-75">({{ $sp->granularitas }})</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $stColor }}">{{ $sp->live_status ?? $sp->status }}</span>
            </a>
        @endforeach
    </div>

    @if ($selectedSplit)
        @php
            $statusBadge = match($selectedSplit->live_status ?? $selectedSplit->status) {
                'VALID' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'SUMBER KEDALUWARSA' => 'bg-slate-200 text-slate-800 border-slate-300',
                'TIDAK VALID' => 'bg-rose-100 text-rose-800 border-rose-200',
                default => 'bg-amber-100 text-amber-800 border-amber-200',
            };
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Metadata Lengkap Manifest (12 Kolom Wajib PDF Hal. 26) --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-sm text-slate-900">Metadata Manifest Pembagian Data: <span class="font-mono text-indigo-700">{{ $selectedSplit->split_id }}</span></h2>
                        <p class="text-[11px] text-slate-500">Pemilik Eksperimen: <strong>{{ $selectedSplit->created_by }}</strong> &bull; Read-Only bagi Admin</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $statusBadge }}">
                        Status Pemeriksaan: {{ $selectedSplit->live_status ?? $selectedSplit->status }}
                    </span>
                </div>

                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">split_id / versi</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $selectedSplit->split_id }} / {{ $selectedSplit->versi }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">dataset_clean_id / version</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $selectedSplit->dataset_clean_version }} ({{ $selectedSplit->datasetVersion?->status ?? '-' }})</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">aggregate_id / version</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $selectedSplit->aggregate_id }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">feature_dataset_id / version</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">{{ $selectedSplit->feature_dataset_id }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">target / granularitas</div>
                        <div class="font-semibold text-slate-900 mt-0.5">{{ $selectedSplit->target }} &bull; {{ $selectedSplit->granularitas }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500">split_ratio &amp; metode</div>
                        <div class="font-bold text-indigo-700 mt-0.5">{{ $selectedSplit->split_ratio }} &bull; {{ $selectedSplit->metode_split }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200">
                        <div class="text-indigo-700 font-semibold">Rentang TRAIN ({{ $selectedSplit->n_train }} baris supervised)</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">
                            {{ $selectedSplit->train_start?->format('d M Y') }} s.d. {{ $selectedSplit->train_end?->format('d M Y') }}
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
                        <div class="text-emerald-700 font-semibold">Rentang TEST ({{ $selectedSplit->n_test }} baris held-out)</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5">
                            {{ $selectedSplit->test_start?->format('d M Y') }} s.d. {{ $selectedSplit->test_end?->format('d M Y') }}
                        </div>
                    </div>
                    <div class="sm:col-span-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500 mb-1">Perbandingan Checksum SHA-256 Sumber</div>
                        <div class="font-mono text-[11px] flex flex-wrap justify-between gap-2">
                            <span>Manifest: <strong>{{ $selectedSplit->source_checksum }}</strong></span>
                            <span>Dataset ({{ $selectedSplit->dataset_clean_version }}): <strong>{{ $selectedSplit->datasetVersion?->checksum ?? '-' }}</strong></span>
                        </div>
                    </div>
                    <div class="sm:col-span-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500 mb-1.5">feature_columns (Tanpa Target Kontemporer)</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($selectedSplit->feature_columns ?? [] as $fc)
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-300 font-mono text-[11px] text-slate-800">{{ $fc }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="sm:col-span-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-slate-500 mb-1">preprocessing_manifest (Fit Pada TRAIN Saja)</div>
                        <div class="font-mono text-[11px] text-slate-800 space-y-1">
                            @foreach ($selectedSplit->preprocessing_manifest ?? [] as $pk => $pv)
                                <div><strong>{{ $pk }}:</strong> {{ is_bool($pv) ? ($pv ? 'true' : 'false') : $pv }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- Checklist Integritas 6-Poin & Form Catatan Koreksi --}}
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                    <h2 class="font-bold text-sm text-slate-900">Checklist Verifikasi Integritas Sumber &amp; Kronologi</h2>
                    <div class="space-y-2.5 text-xs">
                        @foreach ($selectedSplit->checklist ?? [] as $chk)
                            <div class="p-3 rounded-xl border {{ $chk['ok'] ? 'bg-emerald-50/50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-bold text-slate-900">{{ $chk['item'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $chk['ok'] ? 'bg-emerald-600 text-white' : 'bg-amber-600 text-white' }}">
                                        {{ $chk['ok'] ? 'LOLOS' : 'PERHATIAN' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-600 mt-1 font-mono">{{ $chk['ket'] }}</div>
                            </div>
                        @endforeach
                    </div>
                    <div class="p-3 rounded-xl bg-slate-100 text-[11px] text-slate-700">
                        <strong>Ringkasan Hasil:</strong> {{ $selectedSplit->validation_result['ringkasan'] ?? '-' }}
                    </div>
                </div>

                {{-- Kirim Catatan Koreksi ke Analis --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
                    <h2 class="font-bold text-sm text-slate-900">Kirim Catatan Koreksi kepada Analis</h2>
                    <p class="text-slate-500">Admin tidak menyetujui metodologi split ataupun mengubah parameter; gunakan formulir ini bila sumber kedaluwarsa atau integritas bermasalah.</p>
                    @if ($selectedSplit->catatan_koreksi)
                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900">
                            <div class="font-bold">Catatan Terakhir ({{ $selectedSplit->dikoreksi_oleh }} &bull; {{ $selectedSplit->waktu_koreksi?->format('d M Y, H:i') }} WIB):</div>
                            <p class="mt-0.5">{{ $selectedSplit->catatan_koreksi }}</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('admin.integritas-manifest.koreksi', $selectedSplit) }}" class="space-y-3">
                        @csrf
                        <textarea name="catatan_koreksi" rows="3" required placeholder="Tulis catatan koreksi integritas sumber/checksum/agregat..."
                                  class="w-full px-3 py-2 border border-slate-300 rounded-xl"></textarea>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold">
                            Kirim Catatan Koreksi (Audit Log)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
