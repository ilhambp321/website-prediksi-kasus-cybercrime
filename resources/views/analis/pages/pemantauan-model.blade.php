@extends('layouts.analis')
@section('title', 'Pemantauan & Drift PSI (FT-N-18)')

@section('content')
<div class="space-y-6" x-data="{ ignoreModal: false }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Publikasi &amp; Pemantauan &bull; FT-N-18</span>
        <h1 class="text-2xl font-bold text-slate-900">Pemantauan Kesesuaian Model &amp; Deteksi Drift (PSI)</h1>
        <p class="text-xs text-slate-500">Pemantauan galat realisasi pasca-publikasi dan Population Stability Index (PSI) per fitur.</p>
    </div>

    @php
        $topDrift = collect($driftIndicators)->sortByDesc(fn ($d) => (float) str_replace(',', '.', (string) ($d['psi'] ?? 0)))->first();
        $hasWarnDrift = collect($driftIndicators)->contains(fn ($d) => !empty($d['warn']));
    @endphp
    <div class="p-5 rounded-2xl {{ $hasWarnDrift ? 'bg-amber-50 border-amber-300 text-amber-950' : 'bg-emerald-50 border-emerald-200 text-emerald-950' }} border text-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="font-bold text-sm">
                @if ($topDrift)
                    {{ $hasWarnDrift ? 'Rekomendasi Latih Ulang Kandidat (Challenger)' : 'Distribusi Fitur Terpantau Stabil' }}
                    &mdash; {{ $topDrift['fitur'] }} (PSI = {{ $topDrift['psi'] }})
                @else
                    Belum Ada Indikator Drift PSI Tersedia
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('analis.pelatihan-model') }}" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold">Mulai Latih Ulang Kandidat (Challenger)</a>
                <button type="button" @click="ignoreModal = true" class="px-4 py-2 rounded-xl bg-white border border-amber-400 text-amber-900 font-semibold">
                    Abaikan Rekomendasi (Wajib Alasan)
                </button>
            </div>
        </div>
        <p><strong>Catatan Drift Aktual 2026+:</strong> Pemantauan drift pada periode uji TRAIN vs TEST saat ini mencerminkan data historis simulasi 2023&ndash;2025. Pemantauan drift pasca-implementasi baru bermakna penuh setelah data aktual tahun 2026+ masuk secara berkelanjutan.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Fitur / Indikator Drift</th>
                    <th class="p-3.5">Nilai PSI</th>
                    <th class="p-3.5">Status Kesehatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($driftIndicators as $di)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $di['fitur'] }}</td>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $di['psi'] }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $di['warn'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $di['status'] }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div x-show="ignoreModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="ignoreModal = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Alasan Mengabaikan Rekomendasi Latih Ulang</h3>
            <form method="POST" action="{{ route('analis.pemantauan-model.dismiss') }}" class="space-y-3">
                @csrf
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan metodologis..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="ignoreModal = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-slate-900 text-white font-bold">Simpan Alasan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
