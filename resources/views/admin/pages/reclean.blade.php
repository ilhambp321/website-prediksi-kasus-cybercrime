@extends('layouts.admin')
@section('title', 'Pembersihan Ulang (F-ADM-29)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Kualitas Data &bull; F-ADM-29</span>
        <h1 class="text-2xl font-bold text-slate-900">Pembersihan Ulang &amp; Pembatalan (Rollback ke RAW)</h1>
        <p class="text-xs text-slate-500">Versi hasil pembersihan lama tetap diarsipkan dan tidak pernah ditimpa.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div>
            <div class="font-bold text-slate-900 text-sm">Kontrol Pembersihan Ulang Dataset {{ $activeDataset?->versi ?? '-' }}</div>
            <div class="text-slate-500">Gunakan saat aturan validasi atau pemetaan sinonim diperbarui.</div>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.reclean.run') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Jalankan Ulang Pembersihan</button>
            </form>
            <form method="POST" action="{{ route('admin.reclean.rollback') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 border border-rose-200 font-semibold hover:bg-rose-100">Kembali ke RAW</button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode Job</th>
                    <th class="p-3.5">Pemicu Pembersihan</th>
                    <th class="p-3.5">Target Dataset</th>
                    <th class="p-3.5">Waktu Eksekusi</th>
                    <th class="p-3.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($recleanJobs as $job)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $job->kode }}</td>
                        <td class="p-3.5">{{ $job->jenis }}</td>
                        <td class="p-3.5 font-mono">{{ $job->target }}</td>
                        <td class="p-3.5 text-slate-500">{{ $job->waktu_mulai?->format('d M Y, H:i') }} WIB</td>
                        <td class="p-3.5"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 font-bold">{{ $job->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
