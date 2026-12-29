@extends('layouts.admin')
@section('title', 'Monitoring Sistem & Model (F-ADM-23 / 3.9)')

@section('content')
@php
    $totalJobs = $jobs->count();
    $selesaiJobs = $jobs->where('status', 'Selesai')->count();
    $gagalJobs = $jobs->where('status', 'Gagal')->count();
    $berjalanJobs = $jobs->whereNotIn('status', ['Selesai', 'Gagal'])->count();
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Audit &amp; Operasional &bull; F-ADM-23 / Bagian 3.9</span>
            <h1 class="text-2xl font-bold text-slate-900">Monitoring Sistem, Artefak Model &amp; 4 Konfigurasi</h1>
            <p class="text-xs text-slate-500">Memantau status FastAPI/Python ML, Laravel, basis data, queue, worker, storage, status artefak model, dan 4 konfigurasi model (LR/RF Mingguan &amp; Bulanan) secara baca saja tanpa menjalankan proses analisis.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.kesiapan-data') }}" class="px-3.5 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-bold text-indigo-700">Kesiapan TRAIN/TEST &rarr;</a>
            <a href="{{ route('admin.antrean-jadwal') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Antrean &amp; Jadwal &rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
        <div class="p-3.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between">
            <span class="text-slate-600">Basis Data MySQL</span>
            <span class="font-bold {{ ($dbOk ?? true) ? 'text-emerald-700' : 'text-rose-700' }}">{{ ($dbOk ?? true) ? 'Online (' . ($dbLatencyMs ?? 0) . ' ms)' : 'Terputus' }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between">
            <span class="text-slate-600">FastAPI / Python ML Engine</span>
            <span class="font-bold {{ ($mlEngineOk ?? true) ? 'text-emerald-700' : 'text-rose-700' }}">{{ ($mlEngineOk ?? true) ? 'Tersedia (scikit-learn)' : 'Tidak Tersedia' }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between">
            <span class="text-slate-600">Penyimpanan Model &amp; Disk</span>
            <span class="font-bold text-slate-800">{{ $diskFreeGb !== null ? "{$diskFreeGb} GB / {$diskTotalGb} GB" : 'Tersedia' }}</span>
        </div>
        <div class="p-3.5 rounded-xl bg-white border border-slate-200 flex items-center justify-between">
            <span class="text-slate-600">Laravel &amp; Queue Worker</span>
            <span class="font-mono font-bold text-indigo-700">PHP {{ PHP_VERSION }} ({{ config('queue.default') }})</span>
        </div>
    </div>

    {{-- Monitoring Enam Konfigurasi Model Tanpa Menjalankan Analisis (3.9) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Monitoring 4 Konfigurasi Model ({{ $latestBatch?->batch_id ?? 'Belum Ada Batch' }}) &mdash; Baca Saja</h2>
            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 font-bold text-[10px]">TANPA KONTROL ANALISIS</span>
        </div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr>
                    <th class="p-3">Konfigurasi</th>
                    <th class="p-3">Granularitas</th>
                    <th class="p-3">Model ID &amp; Versi</th>
                    <th class="p-3">Durasi</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Pesan Error / Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sixConfigs as $sc)
                    <tr>
                        <td class="p-3 font-bold text-slate-900">{{ $sc->algorithm }} <span class="font-mono text-[10px] text-slate-400">({{ $sc->config_code }})</span></td>
                        <td class="p-3">{{ $sc->granularity }}</td>
                        <td class="p-3 font-mono text-indigo-700">{{ $sc->model_id ?? '-' }} ({{ $sc->model_version ?? '-' }})</td>
                        <td class="p-3">{{ $sc->durasi ?? '-' }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ \App\Support\ArtifactStatus::statusBadgeClass($sc->status) }}">{{ $sc->status }}</span></td>
                        <td class="p-3 text-slate-600">{{ $sc->error_message ?: 'Berjalan normal' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-4 text-center text-slate-400">Belum ada eksekusi 6 konfigurasi tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Status Model Artifact: Tersedia, Tidak Tersedia, Versi, Ukuran, Waktu Pembaruan (3.9) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Status Artefak Model (.pkl / Metadata Registri)</div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr>
                    <th class="p-3">Kode &amp; Algoritma</th>
                    <th class="p-3">Granularitas &amp; Versi</th>
                    <th class="p-3">Status Artefak</th>
                    <th class="p-3">Ukuran File</th>
                    <th class="p-3">Waktu Pembaruan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($modelArtifacts as $ma)
                    <tr>
                        <td class="p-3 font-bold text-slate-900"><span class="font-mono text-indigo-700">{{ $ma['kode'] }}</span> &bull; {{ $ma['jenis'] }}</td>
                        <td class="p-3">{{ $ma['granularitas'] }} &bull; <span class="font-mono">{{ $ma['versi'] }}</span></td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $ma['available'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $ma['artifact_status'] }}</span></td>
                        <td class="p-3 font-mono">{{ $ma['ukuran'] }}</td>
                        <td class="p-3 text-slate-500">{{ $ma['updated_at'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500">Total Job Tercatat</div><div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalJobs }}</div></div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500">Selesai Sukses</div><div class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $selesaiJobs }}</div></div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500">Perlu Penanganan (Gagal)</div><div class="text-2xl font-extrabold text-rose-600 mt-1">{{ $gagalJobs }}</div></div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm"><div class="text-xs text-slate-500">Dalam Antrean / Berjalan</div><div class="text-2xl font-extrabold text-indigo-600 mt-1">{{ $berjalanJobs }}</div></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode Job</th>
                    <th class="p-3.5">Jenis Pekerjaan</th>
                    <th class="p-3.5">Target</th>
                    <th class="p-3.5">Waktu Mulai &amp; Durasi</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($jobs as $job)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $job->kode }}</td>
                        <td class="p-3.5">
                            <div class="font-semibold text-slate-900">{{ $job->jenis }}</div>
                            @if ($job->detail_error)
                                <div class="mt-1 px-2.5 py-1 rounded bg-rose-50 border border-rose-200 text-[11px] text-rose-800 font-mono">Error: {{ $job->detail_error }}</div>
                            @endif
                        </td>
                        <td class="p-3.5 font-mono text-slate-700">{{ $job->target }}</td>
                        <td class="p-3.5 text-slate-600 whitespace-nowrap"><div>{{ $job->waktu_mulai?->format('d M Y, H:i') }} WIB</div><div class="text-[11px] text-slate-400">Durasi: {{ $job->durasi ?? '-' }}</div></td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $job->status === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : ($job->status === 'Gagal' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $job->status }} ({{ $job->progres ?? ($job->status === 'Selesai' ? 100 : 0) }}%)
                            </span>
                            <div class="text-[10px] text-slate-400 mt-1">Pemilik: {{ $job->pemilik ?? 'Sistem' }} &bull; Retry: {{ $job->retry_count ?? 0 }}</div>
                        </td>
                        <td class="p-3.5 text-right">
                            @if ($job->status === 'Gagal')
                                <form method="POST" action="{{ route('admin.monitoring.retry', $job) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">Jalankan Ulang</button>
                                </form>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
