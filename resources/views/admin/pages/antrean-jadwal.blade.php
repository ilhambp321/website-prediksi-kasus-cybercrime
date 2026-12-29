@extends('layouts.admin')
@section('title', 'Antrean & Jadwal Pekerjaan (F-ADM-32 / 3.10)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Audit &amp; Operasional &bull; F-ADM-32 / Bagian 3.10</span>
            <h1 class="text-2xl font-bold text-slate-900">Antrean Pekerjaan, Batch Induk &amp; Jadwal Terjadwal</h1>
            <p class="text-xs text-slate-500">Daftar job (ID, jenis, pemilik, waktu mulai, durasi, status queued/processing/completed/failed/cancelled, percobaan ulang) serta detail batch induk dan 6 subproses konfigurasi model tanpa mengubah parameter ilmiah model.</p>
        </div>
        <a href="{{ route('admin.monitoring') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Monitoring Layanan &amp; Artefak &rarr;</a>
    </div>

    {{-- Detail Batch Induk & Enam Subproses Konfigurasi Model (3.10) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Detail Batch Induk &amp; 4 Subproses Konfigurasi Model (Pantau Saja)</h2>
            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px]">{{ $batches->count() }} Batch Terbaru</span>
        </div>
        <div class="divide-y divide-slate-200">
            @forelse ($batches as $batch)
                <div class="p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-extrabold text-indigo-700">{{ $batch->batch_id }}</span>
                            <span class="text-slate-500 ml-2">Dataset: {{ $batch->dataset_versi }} &bull; Pemilik: {{ $batch->created_by }} &bull; Dibuat: {{ $batch->created_at?->format('d M Y, H:i') }} WIB</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full font-bold text-[11px] {{ \App\Support\ArtifactStatus::statusBadgeClass($batch->status) }}">{{ $batch->status }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                        @foreach ($batch->items->filter(fn ($i) => in_array($i->config_code, ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY'], true)) as $sub)
                            <div class="p-2.5 rounded-xl border border-slate-200 bg-slate-50 space-y-1">
                                <div class="font-bold text-slate-900 text-[11px]">{{ $sub->algorithm }}</div>
                                <div class="text-[10px] font-mono text-indigo-700">{{ $sub->granularity }} &bull; {{ $sub->durasi ?? '-' }}</div>
                                <span class="inline-block px-2 py-0.5 rounded-full font-bold text-[10px] {{ \App\Support\ArtifactStatus::statusBadgeClass($sub->status) }}">{{ $sub->status }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-slate-400">Belum ada batch induk 6 konfigurasi tercatat.</div>
            @endforelse
        </div>
    </div>

    {{-- Daftar Job Antrean (3.10) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Daftar Job Antrean Pekerjaan</div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Job ID</th>
                    <th class="p-3.5">Jenis Pekerjaan</th>
                    <th class="p-3.5">Pemilik</th>
                    <th class="p-3.5">Waktu Mulai &amp; Durasi</th>
                    <th class="p-3.5">Status &amp; Retry</th>
                    <th class="p-3.5 text-right">Aksi Operasional</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($recentJobs as $job)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $job->kode }}</td>
                        <td class="p-3.5 font-semibold text-slate-900">{{ $job->jenis }} <span class="block text-[10px] font-mono text-slate-400">Target: {{ $job->target }}</span></td>
                        <td class="p-3.5">{{ $job->pemilik ?? 'Sistem' }}</td>
                        <td class="p-3.5 text-slate-600">{{ $job->waktu_mulai?->format('d M Y, H:i') }} WIB <span class="block text-[10px] text-slate-400">Durasi: {{ $job->durasi ?? '-' }}</span></td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ \App\Support\ArtifactStatus::statusBadgeClass($job->status) }}">{{ $job->status }} ({{ $job->progres ?? 100 }}%)</span>
                            <div class="text-[10px] text-slate-400 mt-1">Percobaan ulang: {{ $job->retry_count ?? 0 }}x</div>
                        </td>
                        <td class="p-3.5 text-right space-x-1">
                            @if ($job->status === 'Gagal')
                                <form method="POST" action="{{ route('admin.monitoring.retry', $job) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-semibold">Retry</button>
                                </form>
                            @endif
                            @if (!in_array($job->status, ['Selesai', 'completed', 'Dibatalkan', 'cancelled'], true))
                                <form method="POST" action="{{ route('admin.monitoring.cancel', $job) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-300 text-rose-700 font-semibold">Batalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada job tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Jadwal Tugas Otomatis --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Jadwal Tugas Otomatis</div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode</th>
                    <th class="p-3.5">Nama &amp; Jenis Tugas Terjadwal</th>
                    <th class="p-3.5">Pemilik</th>
                    <th class="p-3.5">Jadwal / Cron</th>
                    <th class="p-3.5">Eksekusi Berikutnya / Terakhir</th>
                    <th class="p-3.5">Status &amp; Progres</th>
                    <th class="p-3.5 text-right">Kendali Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($schedules as $sch)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $sch->kode }}</td>
                        <td class="p-3.5"><div class="font-semibold text-slate-900">{{ $sch->nama }}</div><div class="text-[11px] text-slate-400">Jenis: {{ $sch->jenis }}</div></td>
                        <td class="p-3.5 text-slate-700">{{ $sch->pemilik ?? 'Admin Sistem' }}</td>
                        <td class="p-3.5"><code class="px-2 py-0.5 rounded bg-slate-100 text-slate-800">{{ $sch->cron }}</code></td>
                        <td class="p-3.5 font-mono text-slate-600">{{ $sch->eksekusi_berikutnya }}</td>
                        <td class="p-3.5"><span class="px-2.5 py-0.5 rounded-full font-bold {{ $sch->status === 'Aktif' ? 'bg-emerald-100 text-emerald-700' : ($sch->status === 'Dijeda' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">{{ $sch->status }} ({{ $sch->progres ?? 100 }}%)</span></td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex gap-1.5">
                                @if ($sch->status !== 'Aktif')
                                    <form method="POST" action="{{ route('admin.antrean-jadwal.status', $sch) }}">@csrf<input type="hidden" name="status" value="Aktif"><button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Aktifkan</button></form>
                                @endif
                                @if ($sch->status !== 'Dijeda')
                                    <form method="POST" action="{{ route('admin.antrean-jadwal.status', $sch) }}">@csrf<input type="hidden" name="status" value="Dijeda"><button type="submit" class="px-2.5 py-1 rounded-lg border border-amber-300 text-amber-800 font-semibold hover:bg-amber-50">Jeda</button></form>
                                @endif
                                @if ($sch->status !== 'Dibatalkan')
                                    <form method="POST" action="{{ route('admin.antrean-jadwal.status', $sch) }}">@csrf<input type="hidden" name="status" value="Dibatalkan"><button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-300 text-rose-700 font-semibold hover:bg-rose-50">Batalkan</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-slate-400">Belum ada jadwal operasional terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
