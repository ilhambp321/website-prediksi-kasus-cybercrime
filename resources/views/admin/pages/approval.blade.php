@extends('layouts.admin')
@section('title', 'Persetujuan Dataset Resmi (F-ADM-15 / 3.8)')

@section('content')
<div class="space-y-6" x-data="{ cancelModal: false, rejectModal: false, checkedReport: true }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-15 / Bagian 3.8</span>
        <h1 class="text-2xl font-bold text-slate-900">Persetujuan Dataset Resmi</h1>
        <p class="text-xs text-slate-500">Meninjau hasil validasi impor CSV bersih 15 kolom, cakupan periode 2023&ndash;2025, menetapkan dataset aktif/resmi beserta tanggal berlaku, dan mengirim notifikasi ke Analis.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <div class="text-slate-500">Dataset Kandidat / Aktif Saat Ini</div>
                <div class="text-lg font-bold text-slate-900 font-mono">{{ $dataset?->versi ?? '-' }} &mdash; {{ $dataset?->nama_berkas ?? 'Belum ada dataset' }}</div>
                <div class="text-slate-500 mt-1">
                    Skor Kualitas: <strong class="text-indigo-700">{{ number_format($dataset?->skor_kualitas ?? 0, 1, ',', '.') }}%</strong> &bull;
                    Cakupan Periode: <strong class="font-mono">{{ $periodCoverage['min'] ?? ($dataset?->periode_mulai?->format('Y-m-d') ?? '2023-01-01') }} s.d. {{ $periodCoverage['max'] ?? ($dataset?->periode_selesai?->format('Y-m-d') ?? '2025-12-31') }}</strong> &bull;
                    Baris Bersih: <strong>{{ number_format($cleanRowsCount ?? ($dataset?->baris_clean ?? 0), 0, ',', '.') }}</strong>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full font-bold text-sm {{ ($dataset?->status ?? '') === 'Disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $dataset?->status ?? '-' }} ({{ \App\Support\ArtifactStatus::mapDatasetStatusLabel($dataset?->status) }})
            </span>
        </div>

        <div class="space-y-3">
            <div class="font-bold text-slate-700 uppercase">Prasyarat Wajib Persetujuan Dataset Bersih:</div>
            <div class="p-3.5 rounded-xl border flex items-center justify-between {{ ($cleanRowsCount ?? 0) > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                <div><strong>1. Validasi Impor CSV 15 Kolom:</strong> {{ ($cleanRowsCount ?? 0) > 0 ? number_format($cleanRowsCount, 0, ',', '.') . ' baris bersih valid (ID unik, kategori master, rentang nilai sesuai).' : 'Belum ada baris bersih terimpor!' }}</div>
            </div>
            <div class="p-3.5 rounded-xl border bg-slate-50 border-slate-200 flex items-center justify-between">
                <label class="flex items-center gap-2.5 cursor-pointer font-semibold text-slate-800">
                    <input type="checkbox" x-model="checkedReport" class="w-4 h-4 accent-indigo-600">
                    <span>2. Laporan Kualitas &amp; Profil Dataset Bersih (F-ADM-14) serta cakupan 2023&ndash;2025 telah ditinjau.</span>
                </label>
                <a href="{{ route('admin.quality-report') }}" class="text-indigo-600 font-semibold hover:underline">Buka Laporan</a>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <div class="text-slate-500">
                Penyetuju: <strong>{{ $dataset?->penyetuju ?? '-' }}</strong> &bull;
                Waktu Persetujuan: <strong>{{ $dataset?->waktu_setuju?->format('d M Y, H:i') ?? '-' }}</strong>
            </div>
            <div class="flex flex-wrap gap-2 items-center">
                @if (($dataset?->status ?? '') === 'Disetujui')
                    <button type="button" @click="cancelModal = true" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold">
                        Batalkan Persetujuan (Dengan Alasan)
                    </button>
                @elseif ($dataset)
                    <button type="button" @click="rejectModal = true" class="px-4 py-2.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-bold">
                        Tolak Dataset (Dengan Alasan)
                    </button>
                    <form method="POST" action="{{ route('admin.approval.approve') }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="dataset_id" value="{{ $dataset->id }}">
                        <label class="text-[11px] font-semibold text-slate-600">Tgl Berlaku:</label>
                        <input type="date" name="tanggal_berlaku" value="{{ now()->toDateString() }}" class="px-2.5 py-2 border border-slate-300 rounded-lg">
                        <label class="flex items-center gap-1.5 font-semibold text-slate-700">
                            <input type="checkbox" name="jadikan_resmi" value="1" checked class="accent-indigo-600"> Tetapkan Resmi &amp; Notifikasi Analis
                        </label>
                        <button type="submit" :disabled="!checkedReport || {{ ($cleanRowsCount ?? 0) <= 0 ? 'true' : 'false' }}"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:text-slate-500 text-white font-bold shadow">
                            Setujui Dataset Resmi Sekarang
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Daftar Dataset Tervalidasi &amp; Riwayat Penetapan Dataset Resmi</div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr>
                    <th class="p-3">Versi &amp; Berkas</th>
                    <th class="p-3">Skor Kualitas</th>
                    <th class="p-3">Baris CLEAN</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Penyetuju &amp; Tanggal Berlaku</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($candidateDatasets as $cd)
                    <tr>
                        <td class="p-3 font-bold text-slate-900"><span class="font-mono text-indigo-700">{{ $cd->versi }}</span> &mdash; {{ $cd->nama_berkas }}</td>
                        <td class="p-3 font-mono font-bold">{{ number_format($cd->skor_kualitas, 1, ',', '.') }}%</td>
                        <td class="p-3 font-mono">{{ number_format($cd->baris_clean, 0, ',', '.') }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ \App\Support\ArtifactStatus::statusBadgeClass($cd->status) }}">{{ $cd->status }}</span></td>
                        <td class="p-3 text-slate-600">{{ $cd->penyetuju ?? '-' }} &bull; Berlaku: {{ $cd->tanggal_berlaku?->format('d M Y') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="cancelModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="cancelModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Alasan Pembatalan Persetujuan Dataset</h3>
            <form method="POST" action="{{ route('admin.approval.cancel') }}" class="space-y-3">
                @csrf
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan pembatalan persetujuan..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="cancelModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-rose-600 text-white font-semibold">Konfirmasi Pembatalan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="rejectModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="rejectModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Tolak Dataset &amp; Catat Alasan</h3>
            <form method="POST" action="{{ route('admin.approval.reject') }}" class="space-y-3">
                @csrf
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan penolakan atau instruksi perbaikan..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="rejectModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-amber-600 text-white font-semibold">Tolak dengan Alasan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
