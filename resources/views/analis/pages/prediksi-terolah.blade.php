@extends('layouts.analis')
@section('title', 'Prediksi Dataset Terolah (FT-N-14)')

@section('content')
<div class="space-y-6"
     x-data="{
         gran: 'Mingguan',
         horizon: 52,
         bounds: {
             Mingguan: { min: 4, max: 52, unit: 'Minggu' },
             Bulanan: { min: 3, max: 12, unit: 'Bulan' }
         }
     }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Prediksi &bull; FT-N-14</span>
        <h1 class="text-2xl font-bold text-slate-900">Prediksi dari Dataset Time Series Terolah</h1>
        <p class="text-xs text-slate-500">Horizon Analis hingga 12 bulan: Mingguan 4&ndash;52 minggu (horizon teruji 4&ndash;12 mgg), Bulanan 3&ndash;12 bulan (1&ndash;6 bln eksperimental, 7&ndash;12 bln indikatif). Target kerugian dinonaktifkan sampai lolos uji.</p>
    </div>

    <form method="POST" action="{{ route('analis.prediksi-terolah.run') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Granularitas Dataset Time Series</label>
                <select name="granularitas" x-model="gran" @change="horizon = bounds[gran].max" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    <option value="Mingguan">TS-Mingguan (4&ndash;52 Minggu / 12 Bulan)</option>
                    <option value="Bulanan">TS-Bulanan Eksperimental (3&ndash;12 Bulan)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">
                    Horizon Prediksi (<span x-text="bounds[gran].min + '–' + bounds[gran].max + ' ' + bounds[gran].unit"></span>)
                </label>
                <input type="number" name="horizon" x-model.number="horizon" :min="bounds[gran].min" :max="bounds[gran].max" required
                       class="w-full px-3 py-2 border border-slate-300 rounded-xl font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Pilihan Model</label>
                <select name="model_choice" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <option>Keduanya (LR &amp; Random Forest)</option>
                    <option>Model Aktif Saja ({{ $activeModel?->kode ?? 'MDL-LR-MGG-01' }})</option>
                    <option>Model DRAFT (MDL-LR-04)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Target Pemodelan (Terpisah Ketat)</label>
                <select name="target_type" class="w-full px-3 py-2 border border-slate-300 rounded-xl font-bold">
                    <option value="case_count" selected>Jumlah Kasus (case_count &mdash; Target Utama)</option>
                    <option value="kerugian_rp" disabled>Total Kerugian_Rp (Dinonaktifkan sementara &mdash; gunakan Statistik Deskriptif)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Dimensi / Irisan Prediksi</label>
                <select name="target_dimensi" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                    <option>Total Nasional (Disarankan &mdash; Sampel Penuh)</option>
                    <option>Kasus per Jenis_Kejahatan (Penipuan Online)</option>
                    <option>Kasus per Wilayah (DKI Jakarta &mdash; Hati-hati Provinsi Kecil ~11 kasus/mgg)</option>
                </select>
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-950 flex flex-wrap items-center justify-between gap-2">
            <div>
                <strong>Peringatan Irisan Kecil &amp; Target Finansial:</strong> Provinsi kecil berisiko bervolume rendah (median ~11 kasus/minggu). Target utama yang stabil adalah <code>case_count</code> nasional; target <code>kerugian_rp</code> dinonaktifkan sampai lolos uji.
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                Jalankan Prediksi (Hasil Berstatus DRAFT)
            </button>
        </div>
    </form>
</div>
@endsection
