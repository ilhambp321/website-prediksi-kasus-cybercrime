@extends('layouts.admin')
@section('title', 'Backup & Restore (F-ADM-22 / 3.11)')

@section('content')
<div class="space-y-6" x-data="{ restoreModal: false, selectedBackupId: null, selectedBackupCode: '', selectedBackupLabel: '' }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Audit &amp; Operasional &bull; F-ADM-22 / Bagian 3.11</span>
            <h1 class="text-2xl font-bold text-slate-900">Manajemen Backup, Restore &amp; Verifikasi Integritas</h1>
            <p class="text-xs text-slate-500">Jadwal backup database, dataset, konfigurasi, dan model artifact. Setiap restore wajib otorisasi dan tercatat di Audit Log.</p>
        </div>
        <form method="POST" action="{{ route('admin.backup-restore.backup') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                + Jalankan Backup Manual Sekarang
            </button>
        </form>
    </div>

    <div class="p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex flex-wrap items-center justify-between gap-2">
        <span><strong>Jadwal Backup Otomatis:</strong> {{ $backupSchedule }}</span>
        <span class="font-mono font-bold">Lokasi Penyimpanan: storage/app/backups/</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Riwayat Backup, Ukuran, Status &amp; Lokasi Penyimpanan</h2>
            <span class="text-xs text-slate-500">{{ $backups->count() }} snapshot tersimpan</span>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode Snapshot</th>
                    <th class="p-3.5">Waktu Backup</th>
                    <th class="p-3.5">Ukuran</th>
                    <th class="p-3.5">Cakupan &amp; Lokasi Penyimpanan</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($backups as $bkp)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $bkp->kode }}</td>
                        <td class="p-3.5 font-semibold text-slate-800">{{ $bkp->label_waktu }}</td>
                        <td class="p-3.5 font-mono text-slate-600">{{ $bkp->ukuran }}</td>
                        <td class="p-3.5 text-slate-600">{{ $bkp->cakupan }}</td>
                        <td class="p-3.5"><span class="px-2.5 py-0.5 rounded-full font-bold {{ $bkp->status === 'Berhasil' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $bkp->status }}</span></td>
                        <td class="p-3.5 text-right whitespace-nowrap space-x-1">
                            <form method="POST" action="{{ route('admin.backup-restore.verify', $bkp) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-emerald-300 text-emerald-800 hover:bg-emerald-50 font-semibold">Verifikasi Integritas</button>
                            </form>
                            <button type="button"
                                    @click="restoreModal = true; selectedBackupId = {{ $bkp->id }}; selectedBackupCode = '{{ $bkp->kode }}'; selectedBackupLabel = '{{ addslashes($bkp->label_waktu) }}'"
                                    class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold">
                                Restore / Rollback
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50"><h2 class="font-bold text-sm text-slate-900">Riwayat Operasi Restore &amp; Audit</h2></div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode Restore</th>
                    <th class="p-3.5">Snapshot Sumber</th>
                    <th class="p-3.5">Waktu Eksekusi (WIB)</th>
                    <th class="p-3.5">Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($restores as $rst)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-slate-900">{{ $rst->kode }}</td>
                        <td class="p-3.5 font-mono text-indigo-700 font-semibold">{{ $rst->backup_kode }}</td>
                        <td class="p-3.5 font-mono text-slate-500">{{ $rst->waktu_restore?->format('d M Y, H:i') }} WIB</td>
                        <td class="p-3.5 text-slate-700">{{ $rst->catatan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada riwayat restore sistem.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-show="restoreModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="restoreModal = false" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4 text-xs">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold shrink-0">!</div>
                <div>
                    <h3 class="font-bold text-sm text-slate-900">Konfirmasi Restore &amp; Rollback</h3>
                    <p class="text-slate-600 mt-1">Memulihkan basis data &amp; registri model dari <strong x-text="selectedBackupCode"></strong> (<span x-text="selectedBackupLabel"></span>).</p>
                </div>
            </div>
            <form method="POST" :action="'{{ url('/admin/backup-restore') }}/' + selectedBackupId + '/restore'" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Ketik <code class="px-1.5 py-0.5 bg-rose-50 text-rose-700 rounded">PULIHKAN</code>:</label>
                    <input type="text" name="konfirmasi" required placeholder="PULIHKAN" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-mono uppercase">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="restoreModal = false" class="px-4 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">Eksekusi Restore</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
