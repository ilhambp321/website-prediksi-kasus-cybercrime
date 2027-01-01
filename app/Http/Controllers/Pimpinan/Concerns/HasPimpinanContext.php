<?php

namespace App\Http\Controllers\Pimpinan\Concerns;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

trait HasPimpinanContext
{
    protected function pimpinanContext(string $activeMenu): array
    {
        $shared = Cache::remember('ctx_pimpinan_shared_v1', 300, function () {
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

            $publishedBatch = Schema::hasTable('prediction_batches')
                ? (PredictionBatch::select(['id', 'batch_id', 'dataset_kode', 'publication_status', 'start_year', 'yearly_horizon', 'published_at'])
                    ->where('batch_id', 'like', 'BATCH-WOM-%')
                    ->where('publication_status', 'Published')
                    ->orderByDesc('id')
                    ->first()
                    ?? PredictionBatch::select(['id', 'batch_id', 'dataset_kode', 'publication_status', 'start_year', 'yearly_horizon', 'published_at'])
                        ->where('batch_id', 'like', 'BATCH-WOM-%')
                        ->orderByDesc('id')
                        ->first())
                : null;

            return compact('activeDataset', 'activeModels', 'activeModel', 'publishedBatch');
        });

        $menuMeta = [
            'dashboard' => ['code' => 'PMP-01', 'label' => 'Dashboard Eksekutif & Keandalan'],
            'prediksi-mingguan' => ['code' => 'PMP-02', 'label' => 'Prediksi Mingguan (Minggu 1–4)'],
            'prediksi-bulanan' => ['code' => 'PMP-03', 'label' => 'Prediksi Bulanan (∑ Minggu 1–4)'],
            'prediksi-tahunan' => ['code' => 'PMP-04', 'label' => 'Skenario Proyeksi 2026–2035'],
            'historis' => ['code' => 'PMP-05', 'label' => 'Analisis Tren Historis (2023–2025)'],
            'laporan' => ['code' => 'PMP-06', 'label' => 'Laporan & Unduhan'],
        ];

        return [
            'activeMenu' => $activeMenu,
            'currentMenuMeta' => $menuMeta[$activeMenu] ?? $menuMeta['dashboard'],
            'activeDataset' => $shared['activeDataset'],
            'activeModel' => $shared['activeModel'],
            'activeModels' => $shared['activeModels'],
            'activeModelsCount' => $shared['activeModels']->count(),
            'publishedBatch' => $shared['publishedBatch'],
            'lastActualFormatted' => '2023–2025 (Minggu 1–4)',
            'userLoginHistory' => collect(),
        ];
    }

    protected function logAudit(string $aksi, string $objek, ?string $sebelum = '-', ?string $sesudah = '-'): void
    {
        $user = auth()->user();
        AuditLog::record(
            $user->username ?? $user->email ?? 'teguh.pimpinan',
            $user->peran ?? 'Pimpinan',
            $aksi,
            $objek,
            $sebelum,
            $sesudah,
            request()->ip()
        );
    }
}
