<?php

namespace App\Http\Controllers\Analis\Concerns;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use Illuminate\Support\Facades\Schema;

trait HasAnalisContext
{
    protected function analisContext(string $activeMenu): array
    {
        $activeDataset = DatasetVersion::where('aktif', true)->orderByDesc('id')->first() ?? DatasetVersion::orderByDesc('id')->first();
        $activeModels = AnalystModel::where('status', 'AKTIF')->orderBy('dataset_code')->orderBy('target_metric')->orderBy('jenis')->get();
        $activeModel = $activeModels->first() ?? AnalystModel::orderByDesc('id')->first();
        $latestBatch = Schema::hasTable('prediction_batches')
            ? (PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id')->first() ?? PredictionBatch::orderByDesc('id')->first())
            : null;

        $menuMeta = [
            'beranda' => ['code' => 'ANL-01', 'label' => 'Beranda Kerja Analis', 'group' => 'Utama'],
            'eda-ts' => ['code' => 'ANL-02', 'label' => 'Eksplorasi Data (EDA V1/V2/V3)', 'group' => 'Eksplorasi & Fitur'],
            'rekayasa-fitur' => ['code' => 'ANL-03', 'label' => 'Rekayasa Fitur & Pratinjau', 'group' => 'Eksplorasi & Fitur'],
            'pelatihan-model' => ['code' => 'ANL-04', 'label' => 'Pelatihan 12 Model (LR & RF)', 'group' => 'Pemodelan & Evaluasi'],
            'pengujian-test' => ['code' => 'ANL-05', 'label' => 'Pengujian TEST & Baseline Naive', 'group' => 'Pemodelan & Evaluasi'],
            'evaluasi-model' => ['code' => 'ANL-06', 'label' => 'Evaluasi & Registri Model', 'group' => 'Pemodelan & Evaluasi'],
            'jalankan-prediksi' => ['code' => 'ANL-07', 'label' => 'Jalankan Prediksi (2026–2035)', 'group' => 'Proyeksi M1–M4'],
            'prediksi-mingguan' => ['code' => 'ANL-08', 'label' => 'Prediksi Mingguan (Minggu 1–4)', 'group' => 'Proyeksi M1–M4'],
            'prediksi-bulanan' => ['code' => 'ANL-09', 'label' => 'Prediksi Bulanan (∑ Minggu 1–4)', 'group' => 'Proyeksi M1–M4'],
            'prediksi-tahunan' => ['code' => 'ANL-10', 'label' => 'Skenario Proyeksi 2026–2035', 'group' => 'Proyeksi M1–M4'],
            'hasil-prediksi' => ['code' => 'ANL-11', 'label' => 'Riwayat Prediksi & Batch', 'group' => 'Publikasi'],
            'review-publikasi' => ['code' => 'ANL-12', 'label' => 'Review & Publikasi ke Pimpinan', 'group' => 'Publikasi'],
        ];

        $userLoginHistory = auth()->check()
            ? AuditLog::where('pengguna', auth()->user()->username ?? auth()->user()->email)->orderByDesc('id')->limit(5)->get()
            : collect();

        return [
            'activeMenu' => $activeMenu,
            'currentMenuMeta' => $menuMeta[$activeMenu] ?? $menuMeta['beranda'],
            'activeDataset' => $activeDataset,
            'activeModel' => $activeModel,
            'activeModels' => $activeModels,
            'activeModelsCount' => $activeModels->count(),
            'latestBatch' => $latestBatch,
            'lastActualFormatted' => '2023–2025 (Minggu 1–4)',
            'userLoginHistory' => $userLoginHistory,
        ];
    }

    protected function logAudit(string $aksi, string $objek, ?string $sebelum = '-', ?string $sesudah = '-'): void
    {
        $user = auth()->user();
        AuditLog::record(
            $user->username ?? $user->email ?? 'rina.analis',
            $user->peran ?? 'Analis',
            $aksi,
            $objek,
            $sebelum,
            $sesudah,
            request()->ip()
        );
    }
}
