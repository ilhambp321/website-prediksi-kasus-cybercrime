@php
    $subtabs = [
        ['id' => 'pembagian-data', 'step' => '1', 'label' => 'Pembagian Data (70:30)', 'code' => 'FT-N-23', 'route' => 'analis.pembagian-data'],
        ['id' => 'validasi-split', 'step' => '2', 'label' => 'Validasi Split & Leakage', 'code' => 'FT-N-24', 'route' => 'analis.validasi-split'],
        ['id' => 'pelatihan-model', 'step' => '3', 'label' => 'Pelatihan LR & RF (TRAIN)', 'code' => 'FT-N-25/26', 'route' => 'analis.pelatihan-model'],
        ['id' => 'pengujian-test', 'step' => '4', 'label' => 'Pengujian Out-of-Sample TEST', 'code' => 'FT-N-27', 'route' => 'analis.pengujian-test'],
        ['id' => 'evaluasi-model', 'step' => '5', 'label' => 'Evaluasi & Pemilihan Model', 'code' => 'FT-N-28/11', 'route' => 'analis.evaluasi-model'],
        ['id' => 'siklus-eksperimen', 'step' => '6', 'label' => 'Riwayat & Reproduksibilitas', 'code' => 'FT-N-29', 'route' => 'analis.siklus-eksperimen'],
    ];
@endphp

<div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100 text-[11px]">
        <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold uppercase tracking-wider">Menu Induk Terpadu</span>
            <span class="font-bold text-slate-800">Training, Testing, dan Evaluasi Model</span>
            <span class="hidden md:inline text-slate-500">&bull; Alur bertahap dengan artefak, status &amp; pemisahan TRAIN (70%) vs TEST (30%) yang ketat</span>
        </div>
        <div class="flex items-center gap-2 font-mono text-[11px]">
            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Split: <strong>{{ $activeSplit?->split_id ?? '-' }}</strong></span>
            @if (($trainedWaitingCount ?? 0) > 0)
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">{{ $trainedWaitingCount }} Menunggu Uji TEST</span>
            @endif
        </div>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
        @foreach ($subtabs as $tab)
            @php $active = ($activeMenu ?? '') === $tab['id']; @endphp
            <a href="{{ route($tab['route']) }}"
               class="px-3 py-2 rounded-xl border text-left transition flex flex-col justify-between {{ $active ? 'bg-indigo-600 text-white border-indigo-700 shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200' }}">
                <div class="flex items-center justify-between text-[10px] font-mono {{ $active ? 'text-indigo-100' : 'text-slate-500' }}">
                    <span>Tahap {{ $tab['step'] }}</span>
                    <span>{{ $tab['code'] }}</span>
                </div>
                <div class="text-xs font-bold mt-0.5 leading-tight">{{ $tab['label'] }}</div>
            </a>
        @endforeach
    </div>
</div>
