@extends('layouts.admin')
@section('title', 'Unggah & Versi Dataset (V1, V2, V3)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Manajemen Dataset &bull; Gabungan Unggah, Versi &amp; Pratinjau</span>
        <h1 class="text-2xl font-bold text-slate-900">Unggah &amp; Manajemen Versi Dataset (V1, V2, V3)</h1>
        <p class="text-xs text-slate-500">Unggah pasangan berkas CSV <strong>Training (70%)</strong> &amp; <strong>Testing (30%)</strong> sesuai dimensi V1, V2, atau V3. Sistem memvalidasi kolom wajib, tipe numerik, rentang Minggu 1–4, serta memastikan nol tumpang tindih baris antara Train dan Test.</p>
    </div>

    {{-- Tab Pilih Dataset V1 / V2 / V3 --}}
    <div class="flex flex-wrap gap-2">
        @foreach ($datasetSpecs as $code => $spec)
            <a href="{{ route('admin.upload', ['dataset' => $code]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold border transition {{ $selectedCode === $code ? 'bg-indigo-600 text-white border-indigo-600 shadow' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                {{ $code }} &mdash; {{ implode(' × ', $spec['dims']) }}
            </a>
        @endforeach
    </div>

    {{-- Form Unggah Pasangan CSV Train + Test --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Unggah Pasangan CSV untuk {{ $datasetSpecs[$selectedCode]['label'] }}</h2>
                <p class="text-slate-500">Format standar: <code>Tahun, Bulan, Minggu_Ke, {{ implode(', ', $datasetSpecs[$selectedCode]['dims']) }}, Total_Kasus, Jumlah_Kerugian_Rp</code></p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-slate-100 font-mono text-[11px] text-slate-700">Versi Aktif: {{ $activeByCode[$selectedCode]?->versi ?? '-' }}</span>
        </div>

        <form method="POST" action="{{ route('admin.upload.inspect') }}" enctype="multipart/form-data" class="grid md:grid-cols-2 gap-4">
            @csrf
            <input type="hidden" name="dataset_code" value="{{ $selectedCode }}">

            <div class="p-4 rounded-xl border border-dashed border-indigo-300 bg-indigo-50/30 space-y-2">
                <label class="block font-bold text-slate-800">1. Berkas CSV Training (70%)</label>
                <p class="text-[11px] text-slate-500">Bawaan saat ini: <code>{{ $datasetSpecs[$selectedCode]['train_file'] }}</code></p>
                <input type="file" name="train_file" accept=".csv,.txt" required class="w-full text-xs text-slate-700">
            </div>

            <div class="p-4 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/30 space-y-2">
                <label class="block font-bold text-slate-800">2. Berkas CSV Testing (30%)</label>
                <p class="text-[11px] text-slate-500">Bawaan saat ini: <code>{{ $datasetSpecs[$selectedCode]['test_file'] }}</code></p>
                <input type="file" name="test_file" accept=".csv,.txt" required class="w-full text-xs text-slate-700">
            </div>

            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                    Periksa &amp; Validasi Pasangan CSV {{ $selectedCode }}
                </button>
            </div>
        </form>

        @if ($uploadError)
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 space-y-1">
                <div class="font-bold text-rose-800">Validasi Ditolak ({{ $uploadError['dataset_code'] }})</div>
                <ul class="list-disc pl-5 text-rose-700">
                    @foreach ($uploadError['errors'] as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($preview)
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-emerald-900 text-sm">Validasi Skema &amp; Cek Overlap Lolos ({{ $preview['dataset_code'] }})</div>
                        <div class="text-emerald-800">
                            Train: <strong>{{ number_format($preview['n_train'], 0, ',', '.') }} baris</strong> ({{ $preview['train_name'] }}) &bull;
                            Test: <strong>{{ number_format($preview['n_test'], 0, ',', '.') }} baris</strong> ({{ $preview['test_name'] }}) &bull;
                            Overlap Train/Test: <strong>{{ $preview['overlap_count'] }}</strong>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.upload.confirm') }}">
                        @csrf
                        <input type="hidden" name="dataset_code" value="{{ $preview['dataset_code'] }}">
                        <input type="hidden" name="train_path" value="{{ $preview['train_path'] }}">
                        <input type="hidden" name="test_path" value="{{ $preview['test_path'] }}">
                        <input type="hidden" name="train_name" value="{{ $preview['train_name'] }}">
                        <input type="hidden" name="test_name" value="{{ $preview['test_name'] }}">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow">
                            Konfirmasi &amp; Simpan Versi Baru
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- Gabungan Tabel Versi Dataset (V1, V2, V3) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-900 text-sm">Daftar Versi Dataset (V1, V2, V3)</h2>
            <span class="text-slate-500">Total {{ $datasets->count() }} versi tercatat</span>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <th class="p-3.5">Dataset &amp; Versi</th>
                    <th class="p-3.5">Berkas Train + Test</th>
                    <th class="p-3.5">Train / Test / Overlap</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($datasets as $ds)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">{{ $ds->dataset_code ?? '-' }}</span>
                                <span class="font-mono font-bold text-slate-900">{{ $ds->versi }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">Unggah: {{ $ds->waktu_unggah?->format('d M Y H:i') ?? '-' }} oleh {{ $ds->pengunggah }}</div>
                        </td>
                        <td class="p-3.5 text-[11px] text-slate-700">
                            <div>Train: <code>{{ $ds->train_filename ?? '-' }}</code></div>
                            <div>Test: <code>{{ $ds->test_filename ?? '-' }}</code></div>
                        </td>
                        <td class="p-3.5 font-mono">
                            {{ number_format($ds->train_rows ?? 0, 0, ',', '.') }} / {{ number_format($ds->test_rows ?? 0, 0, ',', '.') }}
                            <span class="block text-[10px] text-emerald-700">Overlap: {{ $ds->overlap_count ?? 0 }}</span>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $ds->aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $ds->aktif ? 'AKTIF' : $ds->status }}
                            </span>
                        </td>
                        <td class="p-3.5 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('admin.versions.download', [$ds, 'split' => 'train']) }}" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Unduh Train</a>
                            <a href="{{ route('admin.versions.download', [$ds, 'split' => 'test']) }}" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Unduh Test</a>
                            @if (!$ds->aktif)
                                <form method="POST" action="{{ route('admin.versions.activate', $ds) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Aktifkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Gabungan Pratinjau Data Dataset Terpilih --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900 text-sm">Pratinjau Data {{ $selectedCode }} ({{ strtoupper($previewSplit) }})</h2>
                <p class="text-[11px] text-slate-500">Menampilkan 15 baris awal dari tabel terstruktur untuk verifikasi dimensi dan nilai target.</p>
            </div>
            <div class="flex gap-1.5">
                <a href="{{ route('admin.upload', ['dataset' => $selectedCode, 'split' => 'train']) }}" class="px-3 py-1.5 rounded-lg border font-semibold {{ $previewSplit === 'train' ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-300 text-slate-700' }}">Train (70%)</a>
                <a href="{{ route('admin.upload', ['dataset' => $selectedCode, 'split' => 'test']) }}" class="px-3 py-1.5 rounded-lg border font-semibold {{ $previewSplit === 'test' ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-300 text-slate-700' }}">Test (30%)</a>
            </div>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-800 text-white text-[11px]">
                    <th class="p-2.5">Tahun</th>
                    <th class="p-2.5">Bulan</th>
                    <th class="p-2.5">Minggu_Ke</th>
                    @if (in_array('Wilayah', $datasetSpecs[$selectedCode]['dims'], true))<th class="p-2.5">Wilayah</th>@endif
                    @if (in_array('Platform', $datasetSpecs[$selectedCode]['dims'], true))<th class="p-2.5">Platform</th>@endif
                    @if (in_array('Jenis_Kejahatan', $datasetSpecs[$selectedCode]['dims'], true))<th class="p-2.5">Jenis_Kejahatan</th>@endif
                    <th class="p-2.5">Jenis_Kelamin_Korban</th>
                    <th class="p-2.5 text-right">Total_Kasus</th>
                    <th class="p-2.5 text-right">Jumlah_Kerugian_Rp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($sampleRows as $r)
                    <tr>
                        <td class="p-2.5 font-mono">{{ $r->tahun }}</td>
                        <td class="p-2.5 font-mono">{{ $r->bulan }}</td>
                        <td class="p-2.5 font-mono">Minggu {{ $r->minggu_ke }}</td>
                        @if (in_array('Wilayah', $datasetSpecs[$selectedCode]['dims'], true))<td class="p-2.5">{{ $r->wilayah }}</td>@endif
                        @if (in_array('Platform', $datasetSpecs[$selectedCode]['dims'], true))<td class="p-2.5">{{ $r->platform }}</td>@endif
                        @if (in_array('Jenis_Kejahatan', $datasetSpecs[$selectedCode]['dims'], true))<td class="p-2.5">{{ $r->jenis_kejahatan }}</td>@endif
                        <td class="p-2.5">{{ $r->jenis_kelamin_korban }}</td>
                        <td class="p-2.5 text-right font-mono font-bold">{{ number_format($r->total_kasus, 0, ',', '.') }}</td>
                        <td class="p-2.5 text-right font-mono">Rp {{ number_format($r->jumlah_kerugian_rp, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
