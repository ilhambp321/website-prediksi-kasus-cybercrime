@extends('layouts.analis')
@section('title', 'Evaluasi & Registri Model')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Gabungan Evaluasi Model + Registri Model</span>
        <h1 class="text-2xl font-bold text-slate-900">Evaluasi Generalisasi &amp; Registri Model Aktif (LR vs RF)</h1>
        <p class="text-xs text-slate-500">Perbandingan Linear Regression dan Random Forest per dataset &amp; target, disertai pemilihan status aktif model.</p>
    </div>

    <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 grid md:grid-cols-2 gap-3">
        <div><strong>Catatan Ekstrapolasi Random Forest:</strong> Random Forest memprediksi rata-rata daun pohon keputusan dari data latih 2023–2025 sehingga cenderung <strong>datar/berulang</strong> ketika memproyeksikan tahun 2026–2035.</div>
        <div><strong>Catatan Ekstrapolasi Linear Regression:</strong> Linear Regression mengekstrapolasi tren waktu secara linier untuk tahun mendatang; nilai negatif otomatis dibatasi minimum 0 (<code>max(0, pred)</code>).</div>
    </div>

    <div class="flex flex-wrap gap-2 text-xs">
        @foreach (['Semua', 'V1', 'V2', 'V3'] as $c)
            <a href="{{ route('analis.evaluasi-model', ['dataset' => $c]) }}"
               class="px-3.5 py-1.5 rounded-lg border font-bold {{ $datasetCode === $c ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $c === 'Semua' ? 'Semua Dataset' : $c }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-600">
                    <th class="p-3">Kode &amp; Versi</th>
                    <th class="p-3">Dataset / Target</th>
                    <th class="p-3">Algoritma</th>
                    <th class="p-3 text-right">sMAPE Train vs Test</th>
                    <th class="p-3 text-right">R&sup2; Test</th>
                    <th class="p-3">Keandalan</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Aksi Registri</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($models as $m)
                    @php
                        $trSmape = $m->training_metrics_json['train']['smape'] ?? null;
                        $teSmape = $m->training_metrics_json['test_period_level']['smape'] ?? $m->smape;
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3">
                            <div class="font-mono font-bold text-indigo-700">{{ $m->kode }}</div>
                            <div class="text-[11px] text-slate-400">{{ $m->versi }}</div>
                        </td>
                        <td class="p-3"><strong>{{ $m->dataset_code }}</strong> &bull; <code>{{ $m->target_metric }}</code></td>
                        <td class="p-3 font-semibold">{{ $m->jenis }}</td>
                        <td class="p-3 text-right font-mono">
                            {{ $trSmape !== null ? number_format($trSmape, 1, ',', '.') . '%' : '-' }} / <strong>{{ number_format($teSmape, 2, ',', '.') }}%</strong>
                        </td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format($m->r2, 2, ',', '.') }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->lampu === 'hijau' ? 'bg-emerald-100 text-emerald-800' : ($m->lampu === 'kuning' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ strtoupper($m->lampu) }}
                            </span>
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $m->status === 'AKTIF' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-600' }}">{{ $m->status }}</span>
                        </td>
                        <td class="p-3 text-right">
                            <form method="POST" action="{{ route('analis.evaluasi-model.activate') }}" class="inline">
                                @csrf
                                <input type="hidden" name="model_id" value="{{ $m->id }}">
                                @if ($m->status === 'AKTIF')
                                    <input type="hidden" name="action" value="archive">
                                    <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Arsipkan</button>
                                @else
                                    <input type="hidden" name="action" value="activate">
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Aktifkan</button>
                                @endif
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
