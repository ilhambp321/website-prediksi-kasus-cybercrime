@extends('layouts.pimpinan')

@section('title', 'Dampak Kerugian Finansial')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-08</span>
        <span class="text-xs text-slate-500">Evaluasi Eskalasi Kerugian Ekonomi Kejahatan Siber</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Dampak Kerugian Finansial</h1>
    </div>

    <a href="{{ route('pimpinan.kerugian.export') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold transition">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
      Ekspor CSV Dampak Kerugian
    </a>
  </div>

  <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
    <div><strong>Catatan Kemencengan (Skewness) &amp; {{ number_format($outlierSummary->cnt ?? 80, 0, ',', '.') }} Outlier Ekstrem:</strong></div>
    <div>Target finansial (<code>kerugian_rp</code>) sangat miring ke kanan: {{ number_format($outlierSummary->cnt ?? 80, 0, ',', '.') }} kasus bernilai ekstrem menyumbang <strong>Rp {{ number_format((float) ($outlierSummary->total_loss ?? 0) / 1000000000000, 2, ',', '.') }} Triliun</strong> dari total Rp {{ number_format((float) ($stats->total_loss ?? 0) / 1000000000000, 2, ',', '.') }} Triliun. Oleh karena itu <strong>Median (Rp {{ number_format(($medianAll ?? 5560000) / 1000000, 2, ',', '.') }} Juta)</strong> lebih menggambarkan kerugian tipikal korban dibandingkan Rata-rata.</div>
  </div>

  <!-- KPI Ringkasan Dengan Outlier vs Tanpa Outlier -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Total Dengan Outlier ({{ number_format((int) ($stats->total_cnt ?? 0), 0, ',', '.') }} kasus)</p>
      <p class="text-xl font-bold text-rose-700 mt-1">
        Rp {{ number_format((float) ($stats->total_loss ?? 0) / 1000000000000, 2, ',', '.') }} Triliun
      </p>
      <p class="text-[11px] text-slate-500 mt-1">Rata-rata: Rp {{ number_format((float) ($stats->avg_loss ?? 0) / 1000000, 2, ',', '.') }} Jt &bull; <strong>Median: Rp {{ number_format(($medianAll ?? 0) / 1000000, 2, ',', '.') }} Jt</strong></p>
    </div>

    <div class="bg-white rounded-xl border border-emerald-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-emerald-700">Total Tanpa Outlier ({{ number_format((int) ($statsNoOutlier->total_cnt ?? 0), 0, ',', '.') }} kasus)</p>
      <p class="text-xl font-bold text-emerald-700 mt-1">
        Rp {{ number_format((float) ($statsNoOutlier->total_loss ?? 0) / 1000000000000, 2, ',', '.') }} Triliun
      </p>
      <p class="text-[11px] text-slate-500 mt-1">Rata-rata: Rp {{ number_format((float) ($statsNoOutlier->avg_loss ?? 0) / 1000000, 2, ',', '.') }} Jt &bull; <strong>Median: Rp {{ number_format(($medianNoOutlier ?? 0) / 1000000, 2, ',', '.') }} Jt</strong></p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Kontribusi {{ number_format($outlierSummary->cnt ?? 80, 0, ',', '.') }} Outlier</p>
      <p class="text-xl font-bold text-amber-700 mt-1">
        Rp {{ number_format((float) ($outlierSummary->total_loss ?? 0) / 1000000000000, 2, ',', '.') }} Triliun
      </p>
      <p class="text-[11px] text-slate-400 mt-1">75,2% total kerugian dari 0,13% kasus</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Basis Data Terisi (Non-Kosong)</p>
      <p class="text-xl font-bold text-blue-700 mt-1">{{ number_format((int) ($stats->total_cnt ?? 0), 0, ',', '.') }} kasus</p>
      <p class="text-[11px] text-slate-400 mt-1">95 kasus tanpa nominal kerugian tetap NULL</p>
    </div>
  </div>

  <!-- Grafik Kerugian per Jenis Kejahatan & Bracket Skala -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Akumulasi Kerugian per Jenis Kejahatan</h2>
      <p class="text-xs text-slate-500 mb-3">Dalam satuan Juta Rupiah (Rp).</p>
      <div class="relative h-64">
        <canvas id="pimpinanLossByCrimeBar"></canvas>
      </div>
    </div>

    <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Distribusi Skala Nilai Kerugian</h2>
      <p class="text-xs text-slate-500 mb-3">Segmentasi kasus berdasarkan besaran nominal kerugian korban.</p>
      <div class="space-y-3 mt-4">
        @foreach($buckets as $b)
          <div>
            <div class="flex items-center justify-between text-xs mb-1">
              <span class="font-medium text-slate-700">{{ $b['skala'] }}</span>
              <span class="font-mono font-semibold text-slate-900">{{ number_format($b['cnt'], 0, ',', '.') }} ({{ number_format($b['pct'], 1, ',', '.') }}%)</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-rose-600 rounded-full" style="width: {{ min(100, $b['pct']) }}%"></div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Tabel Detail per Jenis Kejahatan -->
  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Rincian Nominal Kerugian per Kategori Kejahatan</h2>
    <table class="w-full text-xs text-left">
      <thead class="bg-slate-50 text-slate-600 border-y border-slate-200">
        <tr>
          <th class="py-2.5 px-3 font-semibold">#</th>
          <th class="py-2.5 px-3 font-semibold">Jenis Kejahatan</th>
          <th class="py-2.5 px-3 font-semibold text-right">Total Kerugian (Rp)</th>
          <th class="py-2.5 px-3 font-semibold text-right">Porsi terhadap Total</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @php $grandLoss = max(1, (float) ($stats->total_loss ?? 1)); @endphp
        @forelse($lossByCrime as $idx => $item)
          <tr class="hover:bg-slate-50">
            <td class="py-2.5 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
            <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $item->jenis_kejahatan }}</td>
            <td class="py-2.5 px-3 text-right font-mono font-semibold text-rose-700">Rp {{ number_format((float) $item->total_loss, 0, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-right font-mono text-slate-700">{{ number_format(((float) $item->total_loss / $grandLoss) * 100, 1, ',', '.') }}%</td>
          </tr>
        @empty
          <tr>
            <td colspan="4" class="py-6 text-center text-slate-400">Belum ada data kerugian.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const raw = @json($lossByCrime->map(fn($x) => ['label' => $x->jenis_kejahatan, 'lossJt' => round(((float) $x->total_loss) / 1000000, 2)])->values());
    let attempts = 0;
    function renderLossChart() {
      if (!window.Chart) {
        if (++attempts < 25) setTimeout(renderLossChart, 120);
        return;
      }
      const el = document.getElementById('pimpinanLossByCrimeBar');
      if (!el) return;
      new window.Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
          labels: raw.map(r => r.label),
          datasets: [{
            label: 'Kerugian (Rp Juta)',
            data: raw.map(r => r.lossJt),
            backgroundColor: '#be123c',
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: { y: { beginAtZero: true } }
        }
      });
    }
    renderLossChart();
  });
</script>
@endpush
@endsection
