@extends('layouts.pimpinan')

@section('title', 'Profil Korban (Agregat)')

@section('content')
<div class="space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <div class="flex items-center gap-2">
        <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-semibold">FT-P-07</span>
        <span class="text-xs text-slate-500">Statistik Demografi &amp; Kelompok Terdampak (Tanpa PII/ID_Laporan)</span>
      </div>
      <h1 class="text-xl font-bold text-slate-900 mt-1">Profil Korban (Agregat)</h1>
    </div>

    <form method="GET" action="{{ route('pimpinan.profil-korban') }}" class="flex items-center gap-2">
      <label for="jenis" class="text-xs font-medium text-slate-600">Jenis Kejahatan:</label>
      <select id="jenis" name="jenis" onchange="this.form.submit()" class="px-3 py-2 bg-white border border-slate-300 rounded-lg text-xs font-medium text-slate-700">
        <option value="Semua" @selected($jenisFilter === 'Semua')>Semua Jenis Kejahatan</option>
        @foreach($crimeTypes as $ct)
          <option value="{{ $ct }}" @selected($jenisFilter === $ct)>{{ $ct }}</option>
        @endforeach
      </select>
    </form>
  </div>

  <div class="p-3.5 rounded-xl bg-slate-900 text-white text-xs space-y-1">
    <div><strong class="text-emerald-300">Perlindungan Privasi &amp; Nilai Kosong Sah:</strong> Seluruh statistik profil korban disajikan sebagai <strong>agregat penuh tanpa baris individu atau <code>ID_Laporan</code></strong>.</div>
    <div>Data simulasi mempertahankan kekosongan pada usia (8.907 baris) dan jenis kelamin (8.704 baris) untuk organisasi/korban yang tidak tercatat sebagai kategori <strong>Tidak Diketahui</strong> (sebagian pengisian lain pada dataset ditandai <code>Ada_Nilai_Diisi = 1</code>).</div>
  </div>

  <!-- Charts Demografi -->
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Komposisi Kelompok Korban</h2>
      <p class="text-xs text-slate-500 mb-3">Proporsi kategori pelapor terdampak pada data tervalidasi.</p>
      <div class="relative h-64">
        <canvas id="pimpinanVictimDonut"></canvas>
      </div>
    </div>

    <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
      <h2 class="text-sm font-bold text-slate-900">Distribusi Kelompok Usia &amp; Jenis Kelamin</h2>
      <p class="text-xs text-slate-500 mb-3">Profil rentang usia korban untuk segmentasi kampanye edukasi keamanan siber.</p>
      <div class="relative h-44 mb-4">
        <canvas id="pimpinanAgeBar"></canvas>
      </div>
      <div class="flex flex-wrap gap-3 pt-3 border-t border-slate-100">
        @foreach($genderDist as $g)
          <div class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs">
            <span class="text-slate-500">{{ $g['jk'] }}:</span>
            <span class="font-bold text-slate-900 ml-1">{{ number_format($g['total'], 0, ',', '.') }}</span>
            <span class="text-blue-700 font-semibold ml-1">({{ number_format($g['pct'], 1, ',', '.') }}%)</span>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <!-- Tabel Agregat Kelompok Korban -->
  <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm overflow-x-auto">
    <div class="mb-3">
      <h2 class="text-sm font-bold text-slate-900">Ringkasan Kelompok Korban &amp; Dampak Finansial</h2>
      <p class="text-xs text-slate-500">Hanya menampilkan agregasi statistik kelompok tanpa menampilkan identitas individu pelapor.</p>
    </div>
    <table class="w-full text-xs text-left">
      <thead class="bg-slate-50 text-slate-600 border-y border-slate-200">
        <tr>
          <th class="py-2.5 px-3 font-semibold">Kelompok Korban</th>
          <th class="py-2.5 px-3 font-semibold text-right">Jumlah Kasus</th>
          <th class="py-2.5 px-3 font-semibold text-right">Proporsi</th>
          <th class="py-2.5 px-3 font-semibold text-right">Total Kerugian</th>
          <th class="py-2.5 px-3 font-semibold text-right">Rata-rata / Kasus</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @forelse($victimGroups as $vg)
          <tr class="hover:bg-slate-50">
            <td class="py-2.5 px-3 font-semibold text-slate-800">{{ $vg['kelompok'] }}</td>
            <td class="py-2.5 px-3 text-right font-mono">{{ number_format($vg['total'], 0, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-right font-mono text-blue-700 font-semibold">{{ number_format($vg['pct'], 1, ',', '.') }}%</td>
            <td class="py-2.5 px-3 text-right font-mono text-rose-700">Rp {{ number_format($vg['kerugian'], 0, ',', '.') }}</td>
            <td class="py-2.5 px-3 text-right font-mono text-slate-700">Rp {{ number_format($vg['rata_kerugian'], 0, ',', '.') }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="py-6 text-center text-slate-400">Belum ada data profil korban.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const victimData = @json($victimGroups->map(fn($v) => ['label' => $v['kelompok'], 'total' => (int) $v['total']])->values());
    const ageData = @json(collect($ageDist)->map(fn($a) => ['label' => $a['grup'], 'total' => (int) $a['jml']])->values());
    let attempts = 0;
    function renderVictimCharts() {
      if (!window.Chart) {
        if (++attempts < 25) setTimeout(renderVictimCharts, 120);
        return;
      }
      const dEl = document.getElementById('pimpinanVictimDonut');
      if (dEl) {
        new window.Chart(dEl.getContext('2d'), {
          type: 'doughnut',
          data: {
            labels: victimData.map(v => v.label),
            datasets: [{
              data: victimData.map(v => v.total),
              backgroundColor: ['#1d4ed8', '#0ea5e9', '#6366f1', '#10b981', '#f59e0b', '#ef4444']
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
          }
        });
      }
      const aEl = document.getElementById('pimpinanAgeBar');
      if (aEl) {
        new window.Chart(aEl.getContext('2d'), {
          type: 'bar',
          data: {
            labels: ageData.map(a => a.label),
            datasets: [{
              label: 'Jumlah Korban',
              data: ageData.map(a => a.total),
              backgroundColor: '#0284c7',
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
    renderVictimCharts();
  });
</script>
@endpush
@endsection
