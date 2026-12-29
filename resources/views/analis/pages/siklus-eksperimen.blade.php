@extends('layouts.analis')
@section('title', 'Siklus Eksperimen & Pemilihan Model (FT-N-29)')

@section('content')
<div class="space-y-6">
    @include('analis.partials.modeling-tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pemodelan, Testing &amp; Evaluasi &bull; FT-N-29</span>
            <h1 class="text-2xl font-bold text-slate-900">Siklus Eksperimen &amp; Pemilihan Kandidat Model</h1>
            <p class="text-xs text-slate-500">Pelacakan menyeluruh <code>experiment_id</code>, <code>split_id</code>, metrik <strong>TRAIN vs TEST</strong>, gap overfitting, Model Card, serta aturan promosi model AKTIF.</p>
        </div>
        <form method="GET" action="{{ route('analis.siklus-eksperimen') }}">
            <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white font-semibold">
                @foreach (['Semua', 'ACTIVE', 'TESTED', 'TRAINED', 'REVIEW_REQUIRED', 'APPROVED', 'REJECTED', 'RETIRED'] as $st)
                    <option value="{{ $st }}" @selected($statusFilter === $st)>Status: {{ $st }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Experiment ID &amp; Algoritma</th>
                    <th class="p-3.5">Split Asal &amp; Seed</th>
                    <th class="p-3.5">Metrik TRAIN</th>
                    <th class="p-3.5">Metrik TEST &amp; Gap</th>
                    <th class="p-3.5">Status Siklus</th>
                    <th class="p-3.5 text-right">Aksi Siklus &amp; Model Card</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($experiments as $exp)
                    @php
                        $stBadge = match($exp->status) {
                            'ACTIVE', 'APPROVED' => 'bg-emerald-100 text-emerald-800',
                            'TESTED' => 'bg-indigo-100 text-indigo-800',
                            'TRAINED', 'REVIEW_REQUIRED' => 'bg-amber-100 text-amber-800',
                            'REJECTED' => 'bg-rose-100 text-rose-800',
                            default => 'bg-slate-200 text-slate-700',
                        };
                    @endphp
                    <tr>
                        <td class="p-3.5">
                            <div class="font-mono font-bold text-indigo-700">{{ $exp->experiment_id }} ({{ $exp->versi }})</div>
                            <div class="font-bold text-slate-900">{{ $exp->algoritma }}</div>
                            <div class="text-[11px] text-slate-400">{{ $exp->waktu_eksperimen }} &bull; {{ $exp->pembuat }}</div>
                        </td>
                        <td class="p-3.5 font-mono text-[11px]">
                            <strong>{{ $exp->split_id }}</strong> ({{ $exp->datasetSplit?->split_ratio ?? '70:30' }})<br>
                            Seed: {{ $exp->seed }} &bull; {{ $exp->durasi }}
                        </td>
                        <td class="p-3.5 font-mono text-[11px]">
                            sMAPE: <strong>{{ $exp->train_smape }}%</strong><br>
                            RMSE: {{ $exp->train_rmse }} | R&sup2;: {{ $exp->train_r2 }}
                        </td>
                        <td class="p-3.5 font-mono text-[11px]">
                            @if ($exp->test_smape !== null)
                                sMAPE: <strong class="text-indigo-700">{{ $exp->test_smape }}%</strong> (R&sup2;: {{ $exp->test_r2 }})<br>
                                Gap: <span class="font-bold {{ $exp->overfitting_level === 'Rendah' ? 'text-emerald-700' : 'text-amber-700' }}">{{ $exp->gap_smape }} ({{ $exp->overfitting_level }})</span>
                            @else
                                <span class="text-amber-700 font-bold">Belum Diuji (N/A)</span>
                            @endif
                        </td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $stBadge }}">{{ $exp->status }}</span>
                        </td>
                        <td class="p-3.5 text-right">
                            <div class="inline-flex flex-wrap gap-1 justify-end">
                                <a href="{{ route('analis.siklus-eksperimen.model-card', $exp) }}" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold">Model Card</a>
                                @if ($exp->test_smape === null)
                                    <a href="{{ route('analis.pengujian-test', ['exp' => $exp->experiment_id]) }}" class="px-2.5 py-1 rounded bg-indigo-600 text-white font-semibold">Uji TEST</a>
                                @elseif ($exp->status !== 'ACTIVE')
                                    <form method="POST" action="{{ route('analis.siklus-eksperimen.decide', $exp) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="ACTIVE">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold">Jadikan ACTIVE</button>
                                    </form>
                                    <form method="POST" action="{{ route('analis.siklus-eksperimen.decide', $exp) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="REVIEW_REQUIRED">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-amber-100 text-amber-800 font-semibold">Ajukan Review</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
