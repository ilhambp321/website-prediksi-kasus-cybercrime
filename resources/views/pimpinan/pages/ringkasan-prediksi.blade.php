@extends('layouts.pimpinan')
@section('title', 'Ringkasan Prediksi Cybercrime (5.2)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Publikasi Resmi &bull; Bagian 5.2 (Read-Only)</span>
            <h1 class="text-2xl font-bold text-slate-900">Ringkasan Publikasi Resmi (LR Mingguan) &amp; Skenario Proyeksi (Data Simulasi)</h1>
            <p class="text-xs text-slate-500">Hanya menampilkan model berstatus <strong>PUBLISHED</strong> yang lolos Baseline Naive dan sMAPE TEST &le; 20% pada <code>data_kasus_bersih.csv</code>. Model yang diblokir tidak ditampilkan angka proyeksinya.</p>
        </div>
        @if ($selectedBatch)
            <div class="flex gap-2 text-xs">
                <a href="{{ route('pimpinan.laporan.excel', $selectedBatch) }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Unduh Excel (.xlsx)</a>
                <a href="{{ route('pimpinan.catatan', ['konteks' => 'Ringkasan Prediksi ' . $selectedBatch->batch_id]) }}" class="px-4 py-2 rounded-xl bg-blue-700 text-white font-bold">Beri Arahan</a>
            </div>
        @endif
    </div>

    @if ($selectedBatch)
        {{-- Ringkasan: Hanya LR Mingguan + Status Bulanan + Skenario Proyeksi --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <a href="{{ route('pimpinan.prediksi-mingguan') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-blue-400 transition space-y-2">
                <div class="flex justify-between items-center"><span class="font-bold text-blue-700 uppercase">Prediksi LR Mingguan ({{ $weeklyRows->count() }} Mgg)</span><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">PUBLISHED &bull; LOLOS</span></div>
                @if ($weeklyRows->isNotEmpty())
                    <div class="text-2xl font-extrabold text-slate-900">{{ number_format($weeklyRows->sum('lr'), 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">kasus (LR Mingguan)</span></div>
                    <div class="text-slate-600">Horizon wajar 4&ndash;12 mgg &bull; RF Mingguan diblokir (kalah Naive)</div>
                    <div class="text-[11px] text-slate-400">Interval 95%: {{ $weeklyItem?->uncertainty_validated ? 'Tervalidasi' : 'Terbatas' }}</div>
                @else
                    <div class="text-sm font-bold text-amber-800">Belum ada model mingguan yang lolos uji</div>
                @endif
            </a>

            <a href="{{ route('pimpinan.prediksi-bulanan') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-blue-400 transition space-y-2">
                <div class="flex justify-between items-center"><span class="font-bold text-slate-700 uppercase">Prediksi Bulanan</span><span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold text-[10px]">DIBLOKIR</span></div>
                @if ($monthlyRows->isNotEmpty())
                    <div class="text-2xl font-extrabold text-slate-900">{{ number_format($monthlyRows->sum('lr'), 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">kasus</span></div>
                @else
                    <div class="text-base font-extrabold text-amber-900">Belum ada model bulanan yang lolos uji</div>
                    <div class="text-slate-600">LR Bulanan &amp; RF Bulanan kalah dari Baseline Naive (RF juga sMAPE &gt; 20%).</div>
                    <div class="text-[11px] text-slate-400">{{ $periodElapsedNote ?? 'Catatan: per 23 Desember 2026, periode Januari–Juni 2026 sudah lewat.' }}</div>
                @endif
            </a>

            @php $y2030 = $yearlyRows->firstWhere('tahun', 2030); @endphp
            <a href="{{ route('pimpinan.prediksi-tahunan') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-blue-400 transition space-y-2">
                <div class="flex justify-between items-center"><span class="font-bold text-amber-700 uppercase">Skenario Proyeksi 2026&ndash;2035</span><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">BUKAN PREDIKSI TERUJI</span></div>
                <div class="text-xl font-extrabold text-slate-900">{{ number_format($y2030['tren_berlanjut'] ?? 39037, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">(Tren 2030)</span></div>
                <div class="text-slate-600">Melambat 2030: <strong>{{ number_format($y2030['melambat'] ?? 31886, 0, ',', '.') }}</strong> &bull; Stagnan: <strong>{{ number_format($y2030['stagnan'] ?? 23440, 0, ',', '.') }}</strong></div>
                <div class="text-[11px] text-amber-700">2031&ndash;2035 berlabel Ilustrasi (tanpa CI)</div>
            </a>
        </div>

        {{-- Status Gerbang Evaluasi Keempat Konfigurasi (Tanpa Angka Forecast yang Diblokir) --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3">
            <div class="font-bold text-sm text-slate-900">Keputusan Gerbang Publikasi per Konfigurasi ({{ $selectedBatch->batch_id }})</div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ($fourConfigs as $cfg)
                    @php $m = $cfg->eval_metrics_json ?? []; @endphp
                    <div class="p-3 rounded-xl border {{ $cfg->boleh_publikasi ? 'bg-emerald-50/70 border-emerald-200' : 'bg-rose-50/60 border-rose-200' }}">
                        <div class="flex items-center justify-between gap-1">
                            <strong class="text-slate-900">{{ str_replace(' Regressor', '', $cfg->algorithm) }} ({{ $cfg->granularity }})</strong>
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $cfg->boleh_publikasi ? 'bg-emerald-200 text-emerald-900' : 'bg-rose-200 text-rose-900' }}">
                                {{ $cfg->boleh_publikasi ? 'Lolos' : 'Diblokir' }}
                            </span>
                        </div>
                        <div class="font-mono text-[11px] text-slate-700 mt-1">
                            sMAPE: {{ $cfg->smape_test ?? ($m['test_smape'] ?? '-') }}% &bull; Naive: {{ $m['baseline_naive_smape'] ?? '-' }}%
                        </div>
                        @if (!$cfg->boleh_publikasi && !empty($cfg->alasan_penolakan))
                            <div class="text-[10px] text-rose-800 mt-1">{{ implode('; ', $cfg->alasan_penolakan) }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Metadata Publikasi & Status Kualitas --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3">
            <div class="flex flex-wrap justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <strong>Batch Publikasi Aktif:</strong> <span class="font-mono text-blue-700 font-bold">{{ $selectedBatch->batch_id }}</span> &bull;
                    <strong>Dataset:</strong> {{ $selectedBatch->dataset_versi }} &bull;
                    <strong>Split:</strong> {{ $selectedBatch->split_manifest_id }} (70:30)
                </div>
                <div class="text-slate-500">
                    Dipublikasikan oleh <strong>{{ $selectedBatch->published_by ?? 'rina.analis' }}</strong> pada {{ $selectedBatch->published_at?->format('d M Y, H:i') ?? '-' }} WIB
                </div>
            </div>
            <p class="text-slate-700"><strong>Ringkasan Temuan:</strong> {{ $selectedBatch->ringkasan_temuan }}</p>
            <p class="text-amber-900 bg-amber-50 border border-amber-200 p-3 rounded-xl"><strong>Catatan Kualitas &amp; Keterbatasan:</strong> {{ $selectedBatch->keterbatasan }}</p>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-500">
            Belum ada batch prediksi berstatus <strong>Published</strong> untuk ditampilkan kepada Pimpinan.
        </div>
    @endif

    {{-- Riwayat Publikasi Resmi --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Riwayat Publikasi Resmi (DIPUBLIKASI &amp; DITARIK)</div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr><th class="p-3">Kode</th><th class="p-3">Judul &amp; Versi</th><th class="p-3">Granularitas</th><th class="p-3">Status</th><th class="p-3">Waktu Publikasi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($publicationHistory as $ph)
                    <tr>
                        <td class="p-3 font-mono font-bold text-blue-700">{{ $ph->kode }}</td>
                        <td class="p-3 font-semibold">{{ $ph->judul }} ({{ $ph->versi }})</td>
                        <td class="p-3">{{ $ph->granularitas }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ \App\Support\ArtifactStatus::statusBadgeClass($ph->status) }}">{{ $ph->status }}</span></td>
                        <td class="p-3 text-slate-500">{{ $ph->waktu }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
