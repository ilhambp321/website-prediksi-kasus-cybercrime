@extends('layouts.admin')
@section('title', 'Pusat Laporan Admin (F-ADM-31)')

@section('content')
<div class="space-y-6" x-data="{ filterCat: 'Semua' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Agregasi &amp; Ekspor &bull; F-ADM-31</span>
            <h1 class="text-2xl font-bold text-slate-900">Pusat Laporan &amp; Unduhan Terpusat Admin</h1>
            <p class="text-xs text-slate-500">Kumpulan laporan resmi kualitas data, agregasi nasional, keamanan RBAC, operasional job/backup, dan ringkasan eksekutif dalam format PDF &amp; CSV.</p>
        </div>
        <div class="flex flex-wrap gap-1.5 text-xs">
            @foreach (['Semua', 'Kesiapan TRAIN/TEST', 'Kualitas Data', 'Agregasi', 'Keamanan & Audit', 'Operasional', 'Eksekutif'] as $cat)
                <button type="button" @click="filterCat = '{{ $cat }}'"
                        :class="filterCat === '{{ $cat }}' ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50'"
                        class="px-3 py-1.5 rounded-lg font-semibold transition">
                    {{ $cat }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($reports as $rep)
            <div x-show="filterCat === 'Semua' || filterCat === '{{ $rep['kategori'] }}'"
                 class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                {{ $rep['kategori'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ ($rep['status_sumber'] ?? '') === 'Draft' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $rep['status_sumber'] ?? 'Resmi' }}
                            </span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-mono">{{ $rep['sumber'] }}</span>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900">{{ $rep['judul'] }}</h2>
                    <p class="text-xs text-slate-500">Periode Cakupan: <strong>{{ $rep['periode'] }}</strong></p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <span class="text-[11px] text-slate-400">Setiap unduhan dicatat ke Audit Log</span>
                    <div class="flex gap-2 text-xs">
                        <a href="{{ route('admin.pusat-laporan.download', ['slug' => $rep['slug'], 'format' => 'pdf']) }}"
                           class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">
                            Unduh PDF
                        </a>
                        <a href="{{ route('admin.pusat-laporan.download', ['slug' => $rep['slug'], 'format' => 'csv']) }}"
                           class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold">
                            Unduh CSV
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if (!empty($exportHistory) && $exportHistory->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200 p-4 text-xs">
            <h3 class="font-bold text-slate-800 mb-2">Riwayat Unduhan Terakhir</h3>
            <div class="divide-y divide-slate-100">
                @foreach ($exportHistory->take(5) as $exp)
                    <div class="py-2 flex justify-between text-slate-600">
                        <span><strong class="font-mono text-indigo-700">{{ $exp->kode }}</strong> &bull; {{ $exp->apa }} ({{ $exp->format }})</span>
                        <span class="text-slate-400">{{ $exp->siapa }} &bull; {{ $exp->kapan?->format('d M Y, H:i') }} WIB</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
