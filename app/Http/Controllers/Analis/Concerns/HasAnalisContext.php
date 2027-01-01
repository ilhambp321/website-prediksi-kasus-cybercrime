<?php

namespace App\Http\Controllers\Analis\Concerns;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

trait HasAnalisContext
{
    protected function analisContext(string $activeMenu): array
    {
        $shared = Cache::remember('ctx_analis_shared_v1', 300, function () {
            $activeDataset = DatasetVersion::select(['id', 'kode', 'dataset_code', 'versi', 'status', 'aktif'])
                ->where('aktif', true)
                ->orderByDesc('id')
                ->first()
                ?? DatasetVersion::select(['id', 'kode', 'dataset_code', 'versi', 'status', 'aktif'])
                    ->orderByDesc('id')
                    ->first();

            $activeModels = AnalystModel::select([
                'id', 'kode', 'jenis', 'versi', 'dataset_code', 'target_metric',
                'use_log1p', 'status', 'smape', 'naive_smape', 'r2', 'lampu',
            ])
                ->where('status', 'AKTIF')
                ->orderBy('dataset_code')
                ->orderBy('target_metric')
                ->orderBy('jenis')
                ->get();

            $activeModel = $activeModels->first() ?? AnalystModel::select([
                'id', 'kode', 'jenis', 'versi', 'dataset_code', 'target_metric', 'status',
            ])->orderByDesc('id')->first();

            $latestBatch = Schema::hasTable('prediction_batches')
                ? (PredictionBatch::select(['id', 'batch_id', 'dataset_kode', 'publication_status', 'start_year', 'yearly_horizon', 'created_at'])
                    ->where('batch_id', 'like', 'BATCH-WOM-%')
                    ->orderByDesc('id')
                    ->first()
                    ?? PredictionBatch::select(['id', 'batch_id', 'dataset_kode', 'publication_status', 'start_year', 'yearly_horizon', 'created_at'])
                        ->orderByDesc('id')
                        ->first())
                : null;

            return compact('activeDataset', 'activeModels', 'activeModel', 'latestBatch');
        });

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

        return [
            'activeMenu' => $activeMenu,
            'currentMenuMeta' => $menuMeta[$activeMenu] ?? $menuMeta['beranda'],
            'activeDataset' => $shared['activeDataset'],
            'activeModel' => $shared['activeModel'],
            'activeModels' => $shared['activeModels'],
            'activeModelsCount' => $shared['activeModels']->count(),
            'latestBatch' => $shared['latestBatch'],
            'lastActualFormatted' => '2023–2025 (Minggu 1–4)',
            'userLoginHistory' => collect(),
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
