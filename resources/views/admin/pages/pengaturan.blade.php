@extends('layouts.admin')
@section('title', 'Pengaturan Sistem (F-ADM-20)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Sistem &bull; F-ADM-20</span>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Parameter Operasional &amp; Ambang Sistem</h1>
        <p class="text-xs text-slate-500">Atur ambang batas peringatan lonjakan kasus, jadwal pelatihan ulang model, kebijakan retensi data, dan parameter pembanding internal.</p>
    </div>

    <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900 flex flex-wrap items-center justify-between gap-2">
        <span><strong>Batas Kewenangan (Revisi Terpadu F-ADM-20):</strong> Halaman ini khusus parameter operasional sistem. Pengaturan rasio split awal (<code>70:30</code>), cut-off waktu, fitur lag, serta hyperparameter Linear Regression/Random Forest tetap menjadi kewenangan Analis.</span>
        <a href="{{ route('admin.kesiapan-data') }}" class="font-bold underline shrink-0">Pantau Kesiapan TRAIN/TEST &rarr;</a>
    </div>

    <form method="POST" action="{{ route('admin.pengaturan.save') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6 text-xs">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Ambang Absolut Lonjakan Kasus Harian (kasus/hari)</label>
                <input type="number" name="ambang_absolut_harian" min="1" required
                       value="{{ old('ambang_absolut_harian', $config['ambang_absolut_harian']) }}"
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                <p class="text-[11px] text-slate-400 mt-1">Pemicu peringatan dini di Dashboard Pimpinan &amp; Analis.</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Ambang Persentase Kenaikan Kasus (%)</label>
                <input type="number" name="ambang_persentase_naik" min="1" required
                       value="{{ old('ambang_persentase_naik', $config['ambang_persentase_naik']) }}"
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                <p class="text-[11px] text-slate-400 mt-1">Persentase kenaikan terhadap rata-rata bergerak mingguan.</p>
            </div>

            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">Ambang Peringatan Per Dimensi Utama</label>
                <input type="text" name="ambang_per_dimensi" required
                       value="{{ old('ambang_per_dimensi', $config['ambang_per_dimensi']) }}"
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-mono">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Jadwal Pelatihan Ulang Model (Retraining)</label>
                <select name="jadwal_retraining" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    @foreach (['Harian (Setiap 02:00 WIB)', 'Mingguan (Minggu, 01:00 WIB)', 'Bulanan (Tanggal 1, 00:30 WIB)', 'Manual oleh Analis'] as $opt)
                        <option value="{{ $opt }}" @selected($config['jadwal_retraining'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Masa Retensi Arsip Dataset RAW &amp; Log (Tahun)</label>
                <input type="number" name="retensi_data_tahun" min="1" required
                       value="{{ old('retensi_data_tahun', $config['retensi_data_tahun']) }}"
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Kebijakan Default Hari Kosong (F-ADM-16)</label>
                <select name="kebijakan_hari_kosong_default" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    @foreach (['1-2 hari: Nol Sah | >=3 hari: Review Admin', 'Semua celah: Wajib Review Admin', 'Otomatis Tandai hari_tanpa_data'] as $opt)
                        <option value="{{ $opt }}" @selected($config['kebijakan_hari_kosong_default'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Alasan Perubahan Konfigurasi (Wajib Audit Log)</label>
                <input type="text" name="alasan_perubahan" required placeholder="Tuliskan alasan perubahan kebijakan sistem..."
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-medium">
                <p class="text-[11px] text-slate-400 mt-1">Admin tidak memilih champion atau mengubah parameter eksperimen Analis (dikunci RBAC).</p>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-4">
            <div>
                <div class="font-bold text-slate-900">Aktifkan Pembanding Internal Baseline Naive</div>
                <p class="text-slate-500 mt-0.5">Digunakan sebagai tolok ukur internal terhadap model resmi Linear Regression &amp; Random Forest Regressor.</p>
            </div>
            <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-slate-800">
                <input type="checkbox" name="baseline_naive_aktif" value="1" @checked($config['baseline_naive_aktif']) class="w-4 h-4 accent-indigo-600">
                <span>Aktif</span>
            </label>
        </div>

        <div class="flex justify-end pt-2 border-t border-slate-100">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                Simpan Pengaturan Sistem
            </button>
        </div>
    </form>

    @if (!empty($settingsHistory) && $settingsHistory->count() > 0)
        <div class="bg-white rounded-2xl border border-slate-200 p-4 text-xs">
            <h3 class="font-bold text-slate-800 mb-2">Riwayat Perubahan Konfigurasi Sistem</h3>
            <div class="divide-y divide-slate-100">
                @foreach ($settingsHistory as $sh)
                    <div class="py-2 flex flex-wrap justify-between gap-2 text-slate-600">
                        <span><strong class="text-slate-800">{{ $sh->pengguna }}</strong> &bull; {{ $sh->sesudah }}</span>
                        <span class="text-slate-400">{{ $sh->waktu?->format('d M Y, H:i') }} WIB</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
