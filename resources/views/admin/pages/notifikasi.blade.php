@extends('layouts.admin')
@section('title', 'Pusat Notifikasi Admin (3.14)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Audit &amp; Operasional &bull; Bagian 3.14</span>
            <h1 class="text-2xl font-bold text-slate-900">Pusat Notifikasi Operasional Admin</h1>
            <p class="text-xs text-slate-500">Notifikasi unggah/validasi dataset, perubahan dataset resmi, kegagalan batch/layanan, artefak model hilang, serta publikasi ditarik/masalah kualitas.</p>
        </div>
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Tandai Semua Sudah Dibaca</button>
        </form>
    </div>

    <form method="GET" action="{{ route('admin.notifikasi') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap gap-2 text-xs">
        @foreach (['Semua', 'Dataset', 'Kegagalan Job', 'Publikasi', 'Artefak'] as $opt)
            <button type="submit" name="jenis" value="{{ $opt }}"
                    class="px-3 py-1.5 rounded-lg font-semibold {{ $jenis === $opt ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $opt }}
            </button>
        @endforeach
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 text-xs shadow-sm">
        @forelse ($items as $n)
            <div class="p-4 flex flex-wrap items-center justify-between gap-3 {{ $n->dibaca ? '' : 'bg-indigo-50/40' }}">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded font-bold text-[10px] bg-indigo-100 text-indigo-800">{{ $n->jenis }}</span>
                        <span class="text-slate-400">{{ $n->waktu?->format('d M Y, H:i') }} WIB</span>
                        @if (!$n->dibaca)<span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold">BARU</span>@endif
                    </div>
                    <div class="font-bold text-slate-900 text-sm">{{ $n->judul }}</div>
                    <p class="text-slate-600">{{ $n->isi }}</p>
                </div>
                <a href="{{ route('admin.notifications.read', $n) }}" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold shrink-0">Buka Detail &rarr;</a>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400">Tidak ada notifikasi pada kategori terpilih.</div>
        @endforelse
    </div>
</div>
@endsection
