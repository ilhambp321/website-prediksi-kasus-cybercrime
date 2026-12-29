@extends('layouts.pimpinan')

@section('title', 'Platform & Modus Operandi')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-06</span>
        <span class="text-xs text-slate-500">Analisis Agregat Kanal Serangan &amp; Teknik Pelaku</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Platform &amp; Modus Operandi</h1>
    </div>

    <form method="GET" action="{{ route('pimpinan.platform-modus') }}" class="flex items-center gap-2">
      <label for="platform" class="text-xs font-medium text-slate-600">Filter Platform:</label>
      <select id="platform" name="platform" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-700">
        <option value="Semua" @selected($platformFilter === 'Semua')>Semua Platform</option>
        @foreach($topPlatforms as $plat)
          <option value="{{ $plat->platform }}" @selected($platformFilter === $plat->platform)>{{ $plat->platform }}</option>
        @endforeach
      </select>
    </form>
  </div>

  <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-950">
    <strong>Transparansi Fitur Model (Revisi Terpadu):</strong> Ringkasan platform &amp; modus adalah analisis segmen deskriptif agregat dari dataset resmi ({{ $activeDataset?->versi ?? 'v3.2' }}). Variabel platform/modus tidak otomatis menjadi fitur pada model deret waktu nasional (<code>{{ $activeSplit?->feature_dataset_id ?? 'FTR-BULANAN-V3' }}</code> menggunakan lag kasus, tren, indeks bulan, dan kalender peristiwa).
  </div>

  <!-- Top Platform Cards & Chart -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    @php
      $platformChartPayload = $topPlatforms->map(fn($p) => [
          'label' => $p->platform,
          'total' => (int) $p->total,
          'lossJt' => round(((float) $p->kerugian) / 1000000, 2),
      ])->values();
    @endphp
    <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between"
         x-data="pimpinanPlatformChart({{ json_encode($platformChartPayload) }}, {{ json_encode($platformFilter) }}, {{ json_encode(route('pimpinan.platform-modus')) }})"
         x-init="init()">
      <div>
        <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
          <div>
            <h2 class="text-sm font-bold text-slate-900">Sebaran Kasus per Platform</h2>
            <p class="text-xs text-slate-500">Klik batang/irisan atau ubah mode metrik &amp; jenis diagram.</p>
          </div>
          <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-[11px] font-semibold">
            <button type="button" @click="setChartType('bar')"
                    :class="chartType === 'bar' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1 rounded-md transition">Batang</button>
            <button type="button" @click="setChartType('doughnut')"
                    :class="chartType === 'doughnut' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1 rounded-md transition">Donat</button>
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
          <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-semibold">
            <button type="button" @click="setMetric('total')"
                    :class="metric === 'total' ? 'bg-blue-700 text-white' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1 rounded-md transition">Volume Kasus</button>
            <button type="button" @click="setMetric('lossJt')"
                    :class="metric === 'lossJt' ? 'bg-rose-700 text-white' : 'text-slate-600 hover:text-slate-900'"
                    class="px-2.5 py-1 rounded-md transition">Kerugian (Rp Jt)</button>
          </div>
          <span class="text-[11px] text-slate-500 font-medium" x-text="'Total: ' + summaryText()"></span>
        </div>

        <div class="relative w-full" style="height: 270px;">
          <canvas x-ref="platformCanvas"></canvas>
        </div>
      </div>

      <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
        <span>Klik platform pada diagram untuk memfilter tabel modus.</span>
        @if($platformFilter !== 'Semua')
          <a href="{{ route('pimpinan.platform-modus') }}" class="text-blue-700 font-semibold hover:underline">Tampilkan Semua</a>
        @endif
      </div>
    </div>

    <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
      <div class="flex items-center justify-between mb-3">
        <div>
          <h2 class="text-sm font-bold text-slate-900">Peringkat Modus Operandi Teratas</h2>
          <p class="text-xs text-slate-500">
            Menampilkan modus paling dominan{{ $platformFilter !== 'Semua' ? ' pada platform ' . $platformFilter : ' di seluruh platform' }}.
          </p>
        </div>
        @if($platformFilter !== 'Semua')
          <a href="{{ route('pimpinan.platform-modus') }}" class="text-xs text-blue-700 hover:underline font-medium">Reset Filter</a>
        @endif
      </div>
      <table class="w-full text-xs text-left">
        <thead class="bg-slate-50 text-slate-600 border-y border-slate-200">
          <tr>
            <th class="py-2.5 px-3 font-semibold">#</th>
            <th class="py-2.5 px-3 font-semibold">Modus Operandi</th>
            <th class="py-2.5 px-3 font-semibold">Platform Utama</th>
            <th class="py-2.5 px-3 font-semibold text-right">Kasus</th>
            <th class="py-2.5 px-3 font-semibold text-right">Proporsi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          @forelse($topModuses as $idx => $m)
            <tr class="hover:bg-slate-50">
              <td class="py-2.5 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
              <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $m['modus'] }}</td>
              <td class="py-2.5 px-3">
                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $m['platform'] }}</span>
              </td>
              <td class="py-2.5 px-3 text-right font-mono font-semibold text-slate-900">{{ number_format($m['total'], 0, ',', '.') }}</td>
              <td class="py-2.5 px-3 text-right">
                <span class="font-mono text-blue-700 font-semibold">{{ number_format($m['proporsi'], 1, ',', '.') }}%</span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data modus operandi untuk filter terpilih.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Heatmap Platform x Jenis Kejahatan -->
  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
    <div class="mb-3">
      <h2 class="text-sm font-bold text-slate-900">Matriks Intensitas Platform &times; Jenis Kejahatan</h2>
      <p class="text-xs text-slate-500">Korelasi silang antara kanal digital yang dieksploitasi dengan kategori kejahatan siber.</p>
    </div>
    <table class="w-full text-xs border-collapse">
      <thead>
        <tr class="bg-slate-50 border-y border-slate-200 text-slate-600">
          <th class="py-2.5 px-3 text-left font-semibold">Platform</th>
          @foreach($crimeTypes as $ct)
            <th class="py-2.5 px-2 text-center font-semibold">{{ $ct }}</th>
          @endforeach
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @php
          $maxCell = 1;
          foreach ($heatmap as $row) {
              foreach ($crimeTypes as $ct) {
                  $v = $row['values'][$ct] ?? 0;
                  if ($v > $maxCell) $maxCell = $v;
              }
          }
        @endphp
        @forelse($heatmap as $row)
          <tr>
            <td class="py-2.5 px-3 font-semibold text-slate-800 whitespace-nowrap">{{ $row['platform'] }}</td>
            @foreach($crimeTypes as $ct)
              @php
                $val = $row['values'][$ct] ?? 0;
                $ratio = $maxCell > 0 ? ($val / $maxCell) : 0;
                $cellClass = $val === 0
                  ? 'bg-slate-50 text-slate-400'
                  : ($ratio >= 0.7 ? 'bg-blue-700 text-white font-bold' : ($ratio >= 0.35 ? 'bg-blue-200 text-blue-900 font-semibold' : 'bg-blue-50 text-blue-800'));
              @endphp
              <td class="py-2 px-2 text-center font-mono {{ $cellClass }} rounded-sm border border-white">
                {{ number_format($val, 0, ',', '.') }}
              </td>
            @endforeach
          </tr>
        @empty
          <tr>
            <td colspan="{{ count($crimeTypes) + 1 }}" class="py-6 text-center text-slate-400">Matriks belum tersedia.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <!-- Ringkasan Dampak per Platform -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach($topPlatforms->take(4) as $p)
      <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">{{ $p->platform }}</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format((int) $p->total, 0, ',', '.') }} <span class="text-xs font-normal text-slate-500">kasus</span></p>
        <p class="text-xs text-rose-700 font-semibold mt-1">Kerugian Rp {{ number_format((float) $p->kerugian / 1000000, 1, ',', '.') }} Jt</p>
      </div>
    @endforeach
  </div>
</div>

@push('scripts')
<script>
  function pimpinanPlatformChart(rawInput, activeFilter, baseUrl) {
    const raw = JSON.parse(JSON.stringify(rawInput || []));
    const palette = ['#1d4ed8', '#0284c7', '#4f46e5', '#0d9488', '#d97706', '#e11d48', '#7c3aed', '#475569'];
    let chart = null;

    return {
      chartType: 'bar',
      metric: 'total',
      init() {
        this.$nextTick(() => this.render());
      },
      summaryText() {
        if (this.metric === 'lossJt') {
          const sum = raw.reduce((acc, r) => acc + (Number(r.lossJt) || 0), 0);
          return 'Rp ' + sum.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Jt';
        }
        const sum = raw.reduce((acc, r) => acc + (Number(r.total) || 0), 0);
        return sum.toLocaleString('id-ID') + ' kasus';
      },
      setChartType(type) {
        this.chartType = type;
        this.render();
      },
      setMetric(m) {
        this.metric = m;
        this.render();
      },
      render() {
        if (!window.Chart) {
          setTimeout(() => this.render(), 100);
          return;
        }
        const canvas = this.$refs.platformCanvas;
        if (!canvas) return;
        if (chart) {
          chart.destroy();
          chart = null;
        }

        const isLoss = this.metric === 'lossJt';
        const isBar = this.chartType === 'bar';
        const labels = raw.map(r => r.label);
        const values = raw.map(r => isLoss ? Number(r.lossJt) : Number(r.total));
        const totalSum = Math.max(1, values.reduce((a, b) => a + b, 0));

        const bgColors = raw.map((r, idx) => {
          const baseColor = isBar
            ? (isLoss ? '#be123c' : '#1d4ed8')
            : palette[idx % palette.length];
          if (activeFilter && activeFilter !== 'Semua' && r.label !== activeFilter) {
            return isBar ? 'rgba(148, 163, 184, 0.35)' : 'rgba(148, 163, 184, 0.45)';
          }
          return baseColor;
        });

        chart = new window.Chart(canvas.getContext('2d'), {
          type: isBar ? 'bar' : 'doughnut',
          data: {
            labels: labels,
            datasets: [{
              label: isLoss ? 'Kerugian (Rp Juta)' : 'Total Kasus',
              data: values,
              backgroundColor: bgColors,
              borderColor: isBar ? bgColors : '#ffffff',
              borderWidth: isBar ? 0 : 2,
              borderRadius: isBar ? 6 : 0,
            }]
          },
          options: {
            indexAxis: isBar ? 'y' : 'x',
            responsive: true,
            maintainAspectRatio: false,
            onClick: (evt, elements) => {
              if (!elements || !elements.length) return;
              const picked = labels[elements[0].index];
              if (!picked) return;
              const target = (activeFilter === picked)
                ? baseUrl
                : baseUrl + '?platform=' + encodeURIComponent(picked);
              window.location.href = target;
            },
            onHover: (evt, elements) => {
              if (evt?.native?.target) {
                evt.native.target.style.cursor = elements.length ? 'pointer' : 'default';
              }
            },
            plugins: {
              legend: {
                display: !isBar,
                position: 'bottom',
                labels: { boxWidth: 10, font: { size: 11 } }
              },
              tooltip: {
                callbacks: {
                  label: (ctx) => {
                    const val = Number(ctx.raw || 0);
                    const pct = ((val / totalSum) * 100).toFixed(1).replace('.', ',');
                    if (isLoss) {
                      return ctx.label + ': Rp ' + val.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' Jt (' + pct + '%)';
                    }
                    return ctx.label + ': ' + val.toLocaleString('id-ID') + ' kasus (' + pct + '%)';
                  }
                }
              }
            },
            scales: isBar ? {
              x: { beginAtZero: true, grid: { color: '#f1f5f9' } },
              y: { grid: { display: false } }
            } : {}
          }
        });
      }
    };
  }
</script>
@endpush
@endsection
