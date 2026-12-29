@extends('layouts.analis')
@section('title', 'Registri Model (FT-N-12)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pemodelan &amp; Evaluasi &bull; FT-N-12</span>
            <h1 class="text-2xl font-bold text-slate-900">Registri Model Terlatih (LR &amp; Random Forest)</h1>
            <p class="text-xs text-slate-500">Penghapusan permanen dan rollback darurat dikunci khusus Admin sesuai matriks RBAC.</p>
        </div>
        <form method="GET" action="{{ route('analis.registri-model') }}">
            <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white font-semibold">
                <option value="Semua" @selected($statusFilter === 'Semua')>Semua Status (DRAFT / AKTIF / DIARSIPKAN)</option>
                <option value="AKTIF" @selected($statusFilter === 'AKTIF')>AKTIF</option>
                <option value="DRAFT" @selected($statusFilter === 'DRAFT')>DRAFT</option>
                <option value="DIARSIPKAN" @selected($statusFilter === 'DIARSIPKAN')>DIARSIPKAN</option>
            </select>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">ID &amp; Jenis Model</th>
                    <th class="p-3.5">Sumber &amp; Granularitas</th>
                    <th class="p-3.5">Metrik Uji (sMAPE / RMSE)</th>
                    <th class="p-3.5">Pelatih &amp; Tanggal</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($models as $m)
                    <tr>
                        <td class="p-3.5">
                            <div class="font-mono font-bold text-indigo-700">{{ $m->kode }} ({{ $m->versi }})</div>
                            <div class="font-bold text-slate-900">{{ $m->jenis }}</div>
                            <div class="text-[11px] text-slate-400">Seed: {{ $m->seed }}</div>
                        </td>
                        <td class="p-3.5">{{ $m->dataset_sumber }}<br><span class="text-slate-500">{{ $m->granularitas }}</span>
                            @if (isset($experimentsByModel[$m->id]))
                                @php $lx = $experimentsByModel[$m->id]; @endphp
                                <div class="text-[10px] font-mono text-indigo-700 mt-0.5">Split: {{ $lx->split_id }} ({{ $lx->datasetSplit?->feature_dataset_id ?? 'FTR' }})</div>
                            @endif
                        </td>
                        <td class="p-3.5 font-mono">sMAPE: <strong>{{ $m->smape }}%</strong><br>RMSE: <strong>{{ $m->rmse }}</strong></td>
                        <td class="p-3.5 text-slate-600">{{ $m->pelatih }}<br>{{ $m->tanggal_latih }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $m->status === 'AKTIF' ? 'bg-emerald-100 text-emerald-800' : ($m->status === 'DRAFT' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                {{ $m->status }}
                            </span>
                        </td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex flex-wrap gap-1 justify-end">
                                @if ($m->status !== 'AKTIF')
                                    <form method="POST" action="{{ route('analis.registri-model.status', $m) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="AKTIF">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold">Aktifkan</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('analis.registri-model.status', $m) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="DIARSIPKAN">
                                    <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold">Arsipkan</button>
                                </form>
                                <form method="POST" action="{{ route('analis.registri-model.delete-attempt', $m) }}">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded bg-slate-100 text-slate-500 hover:bg-rose-50 hover:text-rose-700 font-semibold" title="Hapus permanen hanya hak Admin">
                                        Hapus (Admin)
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($cmpA && $cmpB)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 text-xs">
            <form method="GET" action="{{ route('analis.registri-model') }}" class="flex flex-wrap items-center justify-between gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <h3 class="font-bold text-sm text-slate-900">Perbandingan Konfigurasi &amp; Metrik Dua Model</h3>
                <div class="flex gap-2">
                    <select name="cmp_a" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-lg font-bold">
                        @foreach ($allModels as $opt)
                            <option value="{{ $opt->kode }}" @selected($cmpA->kode === $opt->kode)>{{ $opt->kode }}</option>
                        @endforeach
                    </select>
                    <select name="cmp_b" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-lg font-bold">
                        @foreach ($allModels as $opt)
                            <option value="{{ $opt->kode }}" @selected($cmpB->kode === $opt->kode)>{{ $opt->kode }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach ([$cmpA, $cmpB] as $m)
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="font-bold text-indigo-700 text-sm">{{ $m->kode }} &mdash; {{ $m->jenis }}</div>
                        <div><strong>Parameter:</strong> <span class="font-mono">{{ $m->params }}</span></div>
                        <div><strong>Fitur:</strong> {{ $m->fitur }}</div>
                        <div><strong>Metrik Uji:</strong> sMAPE {{ $m->smape }}% | RMSE {{ $m->rmse }} | R&sup2; {{ $m->r2 }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
