@extends('layouts.pimpinan')

@section('title', 'Status Penanganan & Kanal')

@section('content')
<div class="space-y-6">
  <div>
    <div class="flex items-center gap-2">
      <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-09</span>
      <span class="text-xs text-slate-500">Pemantauan Progres Tindak Lanjut &amp; Saluran Pelaporan Masyarakat</span>
    </div>
    <h1 class="text-xl font-bold text-slate-900 mt-1">Status Penanganan &amp; Kanal Pelaporan</h1>
    <p class="text-xs text-slate-500 mt-1">
      Cakupan sumber: <strong>{{ $activeDataset?->versi ?? '-' }}</strong> (data terakhir hingga <strong>{{ $lastActualFormatted ?? '-' }}</strong> &bull; Data Simulasi). Status perkara terstandar sesuai <code>data_kasus_bersih.csv</code> (5 status: Dilaporkan, Dalam Penyelidikan, Dalam Penyidikan, Selesai, Dihentikan) tanpa memecah kategori tambahan. Status ini diketahui pasca-laporan sehingga bukan fitur prediktor masa depan.
    </p>
  </div>

  <!-- Summary Cards -->
  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Total Kasus Dipantau</p>
      <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalKasus, 0, ',', '.') }}</p>
      <p class="text-[11px] text-slate-400 mt-1">Akumulasi seluruh status penanganan</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Rata-rata Jeda Pelaporan (Lag)</p>
      <p class="text-2xl font-bold text-blue-700 mt-1">
        {{ $avgLagDays !== null ? number_format($avgLagDays, 1, ',', '.') . ' Hari' : 'N/A' }}
      </p>
      <p class="text-[11px] text-slate-400 mt-1">Selisih rata-rata tanggal kejadian hingga tanggal lapor</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <p class="text-xs font-medium text-slate-500">Kanal Pelaporan Aktif</p>
      <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $kanals->count() }} Kanal</p>
      <p class="text-[11px] text-slate-400 mt-1">Mencakup pelaporan daring dan tatap muka</p>
    </div>
  </div>

  <!-- Charts -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Komposisi Status Penanganan</h2>
      <p class="text-xs text-slate-500 mb-3">Distribusi status penyelesaian penyidikan &amp; klarifikasi.</p>
      <div class="relative h-60 mb-4">
        <canvas id="pimpinanStatusDonut"></canvas>
      </div>
      <div class="space-y-2 border-t border-slate-100 pt-3">
        @foreach($statuses as $st)
          <div class="flex items-center justify-between text-xs">
            <span class="font-medium text-slate-700">{{ $st['status'] }}</span>
            <span class="font-mono font-semibold text-slate-900">{{ number_format($st['total'], 0, ',', '.') }} ({{ number_format($st['pct'], 1, ',', '.') }}%)</span>
          </div>
        @endforeach
      </div>
    </div>

    <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Distribusi Kanal Pelaporan</h2>
      <p class="text-xs text-slate-500 mb-3">Efektivitas saluran penerimaan aduan publik.</p>
      <div class="relative h-60 mb-4">
        <canvas id="pimpinanKanalBar"></canvas>
      </div>
      <div class="space-y-2 border-t border-slate-100 pt-3">
        @foreach($kanals as $kn)
          <div class="flex items-center justify-between text-xs">
            <span class="font-medium text-slate-700">{{ $kn['kanal'] }}</span>
            <span class="font-mono font-semibold text-blue-700">{{ number_format($kn['total'], 0, ',', '.') }} ({{ number_format($kn['pct'], 1, ',', '.') }}%)</span>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const statusData = @json($statuses->map(fn($s) => ['label' => $s['status'], 'total' => (int) $s['total']])->values());
    const kanalData = @json($kanals->map(fn($k) => ['label' => $k['kanal'], 'total' => (int) $k['total']])->values());
    let attempts = 0;
    function renderStatusCharts() {
      if (!window.Chart) {
        if (++attempts < 25) setTimeout(renderStatusCharts, 120);
        return;
      }
      const sEl = document.getElementById('pimpinanStatusDonut');
      if (sEl) {
        new window.Chart(sEl.getContext('2d'), {
          type: 'doughnut',
          data: {
            labels: statusData.map(x => x.label),
            datasets: [{
              data: statusData.map(x => x.total),
              backgroundColor: ['#10b981', '#1d4ed8', '#f59e0b', '#6366f1', '#64748b']
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
          }
        });
      }
      const kEl = document.getElementById('pimpinanKanalBar');
      if (kEl) {
        new window.Chart(kEl.getContext('2d'), {
          type: 'bar',
          data: {
            labels: kanalData.map(x => x.label),
            datasets: [{
              label: 'Laporan Masuk',
              data: kanalData.map(x => x.total),
              backgroundColor: '#1d4ed8',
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
    }
    renderStatusCharts();
  });
</script>
@endpush
@endsection
