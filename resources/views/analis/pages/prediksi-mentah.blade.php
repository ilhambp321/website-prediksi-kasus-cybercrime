@extends('layouts.analis')
@section('title', 'Wizard Prediksi Data Mentah (FT-N-13)')

@section('content')
<div class="space-y-6"
     x-data="{
         step: 1,
         simHitl: true,
         hitlApproved: false,
         steps: ['1. Pilih/Unggah Mentah', '2. Validasi Otomatis', '3. Pembersihan & Pengisian', '4. Agregasi & Fitur', '5. Model & Horizon', '6. Hasil Prediksi DRAFT']
     }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Prediksi &bull; FT-N-13</span>
        <h1 class="text-2xl font-bold text-slate-900">Wizard Prediksi End-to-End dari Data Mentah</h1>
        <p class="text-xs text-slate-500">Memakai profil pra-pemrosesan yang tersimpan bersama model aktif dan berhenti otomatis bila ditemukan anomali kritis.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 text-[11px]">
        <template x-for="(label, idx) in steps" :key="label">
            <div class="p-3 rounded-xl border font-bold"
                 :class="step === (idx + 1) ? 'bg-indigo-600 text-white border-indigo-600' : (step > (idx + 1) ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-white text-slate-400 border-slate-200')"
                 x-text="label"></div>
        </template>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        <div x-show="step === 1" class="space-y-3">
            <h3 class="font-bold text-sm text-slate-900">Langkah 1: Pilih Berkas Mentah &amp; Profil Pra-Pemrosesan Model Aktif</h3>
            <p class="text-slate-600">
                Berkas terpilih: <strong>{{ $activeDataset?->nama_berkas ?? 'Dataset_Cybercrime.xlsx' }}</strong> (13 kolom wajib terverifikasi).
                Profil pra-pemrosesan terikat pada <strong>{{ $activeModel?->kode ?? 'MDL-RF-04' }} ({{ $activeModel?->versi ?? 'v2.4-Bulanan' }})</strong>.
            </p>
            <label class="flex items-center gap-2 font-semibold text-amber-800 bg-amber-50 p-3 rounded-xl border border-amber-200 cursor-pointer">
                <input type="checkbox" x-model="simHitl" class="accent-indigo-600">
                <span>Simulasikan Titik Berhenti Manusia (Temuan Kritis / Antrean Tinjauan Manual Tidak Kosong pada Langkah 2&ndash;3)</span>
            </label>
        </div>

        <div x-show="step === 2 || step === 3" x-cloak class="space-y-4">
            <h3 class="font-bold text-sm text-slate-900">Langkah <span x-text="step"></span>: Pemeriksaan Otomatis &amp; Titik Berhenti Manusia (Human-in-the-Loop)</h3>
            <div x-show="simHitl && !hitlApproved" class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 space-y-3">
                <div class="font-bold text-sm">Jalur Otomatis Berhenti untuk Peninjauan Manusia!</div>
                <p>Ditemukan anomali nilai kosong dan variasi kamus yang belum terkonfirmasi pada berkas mentah. Silakan tinjau sebelum menyetujui lanjut wizard.</p>
                <button type="button" @click="hitlApproved = true" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">
                    Setujui Pra-Pemrosesan &amp; Lanjutkan Wizard
                </button>
            </div>
            <div x-show="!simHitl || hitlApproved" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900">
                Pra-pemrosesan, pembersihan, dan imputasi selesai serta telah disetujui untuk dilanjutkan.
            </div>
        </div>

        <div x-show="step === 4" x-cloak class="space-y-2">
            <h3 class="font-bold text-sm text-slate-900">Langkah 4: Agregasi &amp; Pembentukan Matriks Fitur Otomatis</h3>
            <p class="text-slate-600">Agregasi bulanan (36 titik histori &ge; lag maksimum 12) dan fitur <code>lag(1,2,3,6,12)</code> + <code>rolling(3,6,12)</code> berhasil dibentuk tanpa kebocoran data.</p>
        </div>

        <div x-show="step === 5" x-cloak class="space-y-3">
            <h3 class="font-bold text-sm text-slate-900">Langkah 5: Pemeriksaan Kecocokan Model Aktif &amp; Horizon</h3>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                <div>&bull; Kecocokan Fitur &amp; Granularitas: <strong class="text-emerald-700">Cocok 100% (14 fitur Bulanan)</strong></div>
                <div>&bull; Kecukupan Histori Minimal (Lag 12): <strong class="text-emerald-700">Memenuhi (36 periode tersedia)</strong></div>
                <div>&bull; Horizon Prediksi: <strong>3 Bulan ke Depan (Interval Ketidakpastian 95%)</strong></div>
            </div>
        </div>

        <div x-show="step === 6" x-cloak class="space-y-3">
            <h3 class="font-bold text-sm text-slate-900">Langkah 6: Konfirmasi Pembuatan Hasil Prediksi DRAFT</h3>
            <p class="text-slate-600">Klik tombol di bawah untuk menyimpan artefak hasil prediksi berstatus <strong>DRAFT</strong> ke basis data beserta metadata jalur data mentah.</p>
        </div>

        <div class="flex justify-between pt-3 border-t border-slate-100">
            <button type="button" :disabled="step === 1" @click="step--" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold disabled:opacity-40">
                &larr; Kembali
            </button>
            <button type="button" x-show="step < 6" :disabled="(step === 2 || step === 3) && simHitl && !hitlApproved" @click="step++"
                    class="px-5 py-2 rounded-xl bg-indigo-600 text-white font-bold disabled:bg-slate-300">
                Lanjut &rarr;
            </button>
            <form method="POST" action="{{ route('analis.prediksi-mentah.run') }}" x-show="step === 6" x-cloak>
                @csrf
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                    Simpan Hasil Prediksi DRAFT
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
