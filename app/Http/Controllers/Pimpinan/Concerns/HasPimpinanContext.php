<?php

namespace App\Http\Controllers\Pimpinan\Concerns;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use Illuminate\Support\Facades\Schema;

trait HasPimpinanContext
{
    protected function pimpinanContext(string $activeMenu): array
    {
        $activeDataset = DatasetVersion::where('aktif', true)->orderByDesc('id')->first() ?? DatasetVersion::orderByDesc('id')->first();
        $activeModels = AnalystModel::where('status', 'AKTIF')->orderBy('dataset_code')->orderBy('target_metric')->orderBy('jenis')->get();
        $activeModel = $activeModels->first() ?? AnalystModel::orderByDesc('id')->first();

        $publishedBatch = Schema::hasTable('prediction_batches')
            ? (PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->where('publication_status', 'Published')->orderByDesc('id')->first()
                ?? PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id')->first())
            : null;

        $menuMeta = [
            'dashboard' => ['code' => 'PMP-01', 'label' => 'Dashboard Eksekutif & Keandalan'],
            'prediksi-mingguan' => ['code' => 'PMP-02', 'label' => 'Prediksi Mingguan (Minggu 1–4)'],
            'prediksi-bulanan' => ['code' => 'PMP-03', 'label' => 'Prediksi Bulanan (∑ Minggu 1–4)'],
            'prediksi-tahunan' => ['code' => 'PMP-04', 'label' => 'Skenario Proyeksi 2026–2035'],
            'historis' => ['code' => 'PMP-05', 'label' => 'Analisis Tren Historis (2023–2025)'],
            'laporan' => ['code' => 'PMP-06', 'label' => 'Laporan & Unduhan'],
        ];

        $userLoginHistory = auth()->check()
            ? AuditLog::where('pengguna', auth()->user()->username ?? auth()->user()->email)->orderByDesc('id')->limit(5)->get()
            : collect();

        return [
            'activeMenu' => $activeMenu,
            'currentMenuMeta' => $menuMeta[$activeMenu] ?? $menuMeta['dashboard'],
            'activeDataset' => $activeDataset,
            'activeModel' => $activeModel,
            'activeModels' => $activeModels,
            'activeModelsCount' => $activeModels->count(),
            'publishedBatch' => $publishedBatch,
            'lastActualFormatted' => '2023–2025 (Minggu 1–4)',
            'userLoginHistory' => $userLoginHistory,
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
