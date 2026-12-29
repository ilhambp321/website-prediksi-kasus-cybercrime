@extends('layouts.pimpinan')
@section('title', 'Analisis per Jenis Kejahatan (FT-P-04)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Analisis Kategorikal &bull; FT-P-04</span>
            <h1 class="text-2xl font-bold text-slate-900">Analisis per Jenis Kejahatan (Kategori Baku Kamus Data)</h1>
            <p class="text-xs text-slate-500">Perbandingan volume kasus, rata-rata kerugian, modus terbanyak, platform dominan, dan proyeksi terpublikasi.</p>
        </div>
        <a href="{{ route('pimpinan.catatan', ['konteks' => 'Analisis per Jenis Kejahatan (FT-P-04)']) }}" class="px-4 py-2 rounded-xl bg-blue-700 text-white text-xs font-bold">
            Beri Arahan Jenis Kejahatan
        </a>
    </div>

    <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950">
        <strong>Catatan Evaluasi Kategori (Revisi Terpadu):</strong> Jumlah proyeksi per jenis kejahatan hanya ditampilkan apabila tersedia publikasi <code>DIPUBLIKASI</code> khusus dimensi tersebut; tidak diestimasi secara proporsional dari agregat nasional ({{ $activeSplit?->split_id ?? 'SPL-2026-01' }}). Kategori bersampel kecil ditandai sebagai peringatan agregat.
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-900 text-white uppercase text-[11px]">
                <tr>
                    <th class="p-3.5">Jenis Kejahatan (Baku)</th>
                    <th class="p-3.5">Jumlah Kasus</th>
                    <th class="p-3.5">Proporsi</th>
                    <th class="p-3.5">Rata-Rata Kerugian</th>
                    <th class="p-3.5">Modus Terbanyak</th>
                    <th class="p-3.5">Platform Dominan</th>
                    <th class="p-3.5">Proyeksi Bulanan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($crimes as $c)
                    <tr>
                        <td class="p-3.5 font-bold text-slate-900">{{ $c['jenis'] }}</td>
                        <td class="p-3.5 font-mono font-bold">{{ number_format($c['jumlah'], 0, ',', '.') }}</td>
                        <td class="p-3.5">{{ $c['proporsi'] }}%</td>
                        <td class="p-3.5 font-mono">Rp {{ number_format($c['rata_kerugian'], 0, ',', '.') }}</td>
                        <td class="p-3.5 text-slate-700">{{ $c['modus_utama'] }}</td>
                        <td class="p-3.5 text-slate-700">{{ $c['platform_dominan'] }}</td>
                        <td class="p-3.5 font-mono font-bold text-blue-700">
                            @if ($c['pred_jan'] !== null)
                                {{ number_format($c['pred_jan'], 0, ',', '.') }} kasus
                            @else
                                <span class="text-slate-400 font-sans font-normal italic">Belum tersedia publikasi dimensi</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($cmpA && $cmpB)
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
            <form method="GET" action="{{ route('pimpinan.jenis-kejahatan') }}" class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-bold text-sm text-slate-900">Perbandingan Berdampingan Dua Jenis Kejahatan</h3>
                <div class="flex flex-wrap gap-2">
                    <select name="cmp_a" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-xl font-bold">
                        @foreach ($crimes as $opt)
                            <option value="{{ $opt['jenis'] }}" @selected($cmpA['jenis'] === $opt['jenis'])>{{ $opt['jenis'] }}</option>
                        @endforeach
                    </select>
                    <span class="self-center font-bold text-slate-400">VS</span>
                    <select name="cmp_b" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-xl font-bold">
                        @foreach ($crimes as $opt)
                            <option value="{{ $opt['jenis'] }}" @selected($cmpB['jenis'] === $opt['jenis'])>{{ $opt['jenis'] }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach ([$cmpA, $cmpB] as $idx => $item)
                    <div class="p-4 rounded-2xl border space-y-2 {{ $idx === 0 ? 'bg-blue-50/50 border-blue-200' : 'bg-slate-50 border-slate-200' }}">
                        <div class="font-extrabold text-sm text-slate-900">{{ $item['jenis'] }}</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>Total Kasus: <strong>{{ number_format($item['jumlah'], 0, ',', '.') }} ({{ $item['proporsi'] }}%)</strong></div>
                            <div>Total Kerugian: <strong>Rp {{ number_format($item['total_kerugian'] / 1000000000, 1, ',', '.') }} M</strong></div>
                            <div>Rata-rata Kerugian: <strong>Rp {{ number_format($item['rata_kerugian'], 0, ',', '.') }}</strong></div>
                            <div>Proyeksi Bulanan: <strong class="text-blue-700">{{ $item['pred_jan'] !== null ? number_format($item['pred_jan'], 0, ',', '.') . ' kasus' : 'Belum tersedia publikasi' }}</strong></div>
                        </div>
                        <div>Modus Dominan: <strong>{{ $item['modus_utama'] }}</strong> &bull; Platform: <strong>{{ $item['platform_dominan'] }}</strong></div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
