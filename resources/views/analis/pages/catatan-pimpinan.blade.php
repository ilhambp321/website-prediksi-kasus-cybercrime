@extends('layouts.analis')
@section('title', 'Catatan & Arahan Pimpinan (FT-N-17)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Publikasi &amp; Pemantauan &bull; FT-N-17</span>
        <h1 class="text-2xl font-bold text-slate-900">Catatan &amp; Arahan Pimpinan</h1>
        <p class="text-xs text-slate-500">Pimpinan menulis arahan; Analis menindaklanjuti, membalas, dan menautkan ke versi revisi analisis.</p>
    </div>

    <div class="space-y-4 text-xs">
        @foreach ($directives as $dir)
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900 text-sm">{{ $dir->pengirim }}</span>
                        <div class="text-slate-500">Objek Terkait: <strong>{{ $dir->objek }}</strong> &bull; {{ $dir->waktu }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Prioritas: {{ $dir->prioritas }}</span>
                        <span class="px-2.5 py-0.5 rounded-full font-bold {{ $dir->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $dir->status }}</span>
                    </div>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800">{{ $dir->isi }}</div>
                @if ($dir->balasan)
                    <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-950">
                        <strong>Balasan Analis:</strong> {{ $dir->balasan }}
                    </div>
                @endif
                <form method="POST" action="{{ route('analis.catatan-pimpinan.reply', $dir) }}" class="flex flex-wrap items-center gap-2 pt-1">
                    @csrf
                    <input type="text" name="balasan" value="{{ $dir->balasan }}" placeholder="Tulis balasan tindak lanjut Analis..."
                           class="flex-1 min-w-[220px] px-3 py-2 border border-slate-300 rounded-xl">
                    <button type="submit" name="status" value="Diproses" class="px-3.5 py-2 rounded-xl bg-amber-500 text-white font-bold">Tandai Diproses</button>
                    <button type="submit" name="status" value="Selesai" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold">Tutup &amp; Selesai</button>
                    <a href="{{ route('analis.prediksi-terolah') }}" class="px-3.5 py-2 rounded-xl border border-slate-300 font-semibold hover:bg-slate-50">Buat Analisis Revisi &rarr;</a>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
