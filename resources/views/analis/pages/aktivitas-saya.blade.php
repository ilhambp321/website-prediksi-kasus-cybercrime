@extends('layouts.analis')
@section('title', 'Riwayat Aktivitas Saya (FT-N-20)')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Transparansi Akun &bull; FT-U-06 &amp; FT-N-20</span>
            <h1 class="text-2xl font-bold text-slate-900">Riwayat Aktivitas Saya (Khusus Akun Analis)</h1>
            <p class="text-xs text-slate-500">Hanya menampilkan aktivitas milik akun Anda sendiri. Audit log global seluruh pengguna hanya dapat diakses oleh Admin.</p>
        </div>
        <a href="{{ route('analis.aktivitas-saya.export') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">
            Ekspor Aktivitas Saya (CSV)
        </a>
    </div>

    <form method="GET" action="{{ route('analis.aktivitas-saya') }}" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap gap-3 text-xs">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari aksi atau objek..." class="flex-1 min-w-[200px] px-3 py-2 border border-slate-300 rounded-xl">
        <select name="hasil" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl">
            <option value="Semua" @selected($hasil === 'Semua')>Semua Hasil</option>
            <option value="Berhasil" @selected($hasil === 'Berhasil')>Berhasil</option>
            <option value="Ditolak" @selected($hasil === 'Ditolak')>Ditolak (HTTP 403)</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px]">
                    <th class="p-3.5">Waktu (WIB)</th>
                    <th class="p-3.5">Aksi yang Dilakukan</th>
                    <th class="p-3.5">Objek Terkait</th>
                    <th class="p-3.5">Hasil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($activities as $act)
                    <tr>
                        <td class="p-3.5 font-mono text-slate-500 whitespace-nowrap">{{ $act->waktu?->format('d M Y, H:i') }} WIB</td>
                        <td class="p-3.5 font-semibold text-slate-900">{{ $act->aksi }}</td>
                        <td class="p-3.5 text-slate-600">{{ $act->objek }}</td>
                        <td class="p-3.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ str_contains($act->sesudah, 'Ditolak') ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $act->sesudah }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div>{{ $activities->links() }}</div>
</div>
@endsection
