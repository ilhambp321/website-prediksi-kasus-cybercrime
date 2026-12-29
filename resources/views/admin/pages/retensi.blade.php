@extends('layouts.admin')
@section('title', 'Retensi & Penghapusan Data (3.12)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Sistem &bull; Bagian 3.12</span>
        <h1 class="text-2xl font-bold text-slate-900">Kebijakan Retensi, Arsip &amp; Penghapusan Data</h1>
        <p class="text-xs text-slate-500">Mengelola masa simpan dataset, log, hasil prediksi, dan artefak. Dataset yang sedang digunakan oleh batch aktif atau versi resmi dilindungi otomatis dari penghapusan.</p>
    </div>

    {{-- Kebijakan Retensi --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        @foreach ($policies as $pol)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-1.5">
                <div class="font-bold text-slate-900">{{ $pol['objek'] }}</div>
                <div class="text-lg font-extrabold text-indigo-700">{{ $pol['masa_simpan'] }}</div>
                <div class="text-[11px] text-slate-500">{{ $pol['aturan'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Daftar Dataset & Aksi Arsip/Penghapusan Terproteksi --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Arsip &amp; Penghapusan Dataset (Dengan Konfirmasi, Alasan &amp; Proteksi Batch Aktif)</div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                <tr>
                    <th class="p-3.5">Versi &amp; Berkas</th>
                    <th class="p-3.5">Status &amp; Proteksi</th>
                    <th class="p-3.5">Alasan &amp; Aksi Retensi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($datasets as $ds)
                    @php $protected = $ds->aktif || in_array($ds->id, $activeBatchDatasetIds, true); @endphp
                    <tr>
                        <td class="p-3.5">
                            <div class="font-mono font-bold text-indigo-700">{{ $ds->versi }}</div>
                            <div class="text-slate-600">{{ $ds->nama_berkas }}</div>
                        </td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ \App\Support\ArtifactStatus::statusBadgeClass($ds->status) }}">{{ $ds->status }}</span>
                            @if ($protected)
                                <span class="block mt-1 text-[11px] font-bold text-emerald-700">TERLINDUNGI (Dipakai Versi/Batch Aktif)</span>
                            @endif
                        </td>
                        <td class="p-3.5">
                            @if ($protected)
                                <span class="text-slate-400">Penghapusan diblokir oleh kebijakan proteksi batch aktif.</span>
                            @else
                                <form method="POST" action="{{ route('admin.retensi.action', $ds) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="text" name="alasan" required placeholder="Alasan arsip/hapus (min 5 karakter)..." class="px-2.5 py-1.5 border border-slate-300 rounded-lg min-w-[200px]">
                                    <button type="submit" name="action" value="archive" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white font-semibold">Arsipkan</button>
                                    <button type="submit" name="action" value="delete" onclick="return confirm('Hapus permanen dataset {{ $ds->versi }}?')" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white font-semibold">Hapus Permanen</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Audit Trail Retensi --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 text-xs space-y-2">
        <h3 class="font-bold text-sm text-slate-900">Audit Trail Penghapusan &amp; Pengarsipan</h3>
        @forelse ($retentionLogs as $rl)
            <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 flex justify-between gap-2">
                <span><strong>{{ $rl->aksi }}</strong> ({{ $rl->objek }}) &mdash; {{ $rl->sesudah }}</span>
                <span class="text-slate-400">{{ $rl->waktu }}</span>
            </div>
        @empty
            <div class="text-slate-400">Belum ada catatan retensi atau penghapusan.</div>
        @endforelse
    </div>
</div>
@endsection
