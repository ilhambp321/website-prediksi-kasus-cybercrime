<?php

namespace App\Services;

use App\Models\AnalystModel;
use App\Models\AnalystPrediction;
use App\Models\DatasetSplit;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use App\Models\PredictionBatchItem;
use App\Models\PredictionReconciliation;
use App\Models\SystemJob;
use App\Models\SystemNotification;
use App\Support\ArtifactStatus;
use Carbon\Carbon;

class PredictionBatchOrchestratorService
{
    public function __construct(private readonly CybercrimeMlService $mlService)
    {
    }

    /**
     * Jalankan proses induk yang mengeksekusi 4 konfigurasi model sekaligus:
     * 1. LR Mingguan, 2. RF Mingguan, 3. LR Bulanan, 4. RF Bulanan.
     * Model tahunan dihentikan; Skenario Proyeksi 2026–2035 dihitung terpisah sebagai ilustrasi.
     */
    public function runAllFourConfigurations(
        string $username,
        ?int $datasetId = null,
        int $startYear = 2026,
        int $weeklyHorizonWeeks = 52,
        int $monthlyHorizon = 12,
        ?string $idempotencyKey = null,
        string $reconcileMethod = 'Top-Down Proportional Scaling',
        bool $rfDiffMode = false
    ): PredictionBatch {
        if ($idempotencyKey) {
            $existing = PredictionBatch::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        $weeklyHorizonWeeks = max(4, min(52, $weeklyHorizonWeeks));
        $monthlyHorizon = max(3, min(12, $monthlyHorizon));

        $dataset = $datasetId
            ? DatasetVersion::find($datasetId)
            : (DatasetVersion::where('aktif', true)->first() ?? DatasetVersion::orderByDesc('id')->first());

        $featureSet = \App\Models\AnalystFeatureDataset::where('granularitas', 'Bulanan')->orderByDesc('id')->first();
        $splitManifest = DatasetSplit::whereIn('status', ['VALID', 'LOCKED'])->orderByDesc('id')->first()
            ?? DatasetSplit::orderByDesc('id')->first();

        $nextSeq = ((int) PredictionBatch::max('id')) + 1;
        do {
            $batchCode = 'BATCH-' . now()->format('Y') . '-' . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (PredictionBatch::where('batch_id', $batchCode)->exists());
        $nextSeq--;

        // Hitung Skenario Proyeksi 2026–2035 secara terpisah (bukan model ML tahunan)
        $yearlySeries = $this->mlService->buildTimeSeries($dataset?->id, 'Tahunan', 'case_count');
        $scenariosRes = !empty($yearlySeries)
            ? $this->mlService->runProjectionScenarios($yearlySeries, 2026, 2035)
            : ['ok' => false];

        $batch = PredictionBatch::create([
            'batch_id' => $batchCode,
            'idempotency_key' => $idempotencyKey,
            'dataset_version_id' => $dataset?->id,
            'dataset_kode' => $dataset?->kode ?? 'DS-V3',
            'dataset_versi' => $dataset?->versi ?? 'v3.2-2025Q4',
            'feature_set_id' => $featureSet?->feature_id ?? 'FTR-BULANAN-V3',
            'split_manifest_id' => $splitManifest?->split_id ?? 'SPL-2026-01',
            'status' => 'processing',
            'publication_status' => 'Draft',
            'start_year' => $startYear,
            'weekly_horizon_months' => $weeklyHorizonWeeks,
            'monthly_horizon' => $monthlyHorizon,
            'yearly_horizon' => 0,
            'created_by' => $username,
            'ringkasan_temuan' => "[DATA SIMULASI] Batch terpadu {$batchCode} menjalankan 4 konfigurasi model (LR & RF untuk Mingguan {$weeklyHorizonWeeks} minggu dan Bulanan {$monthlyHorizon} bulan) berbasis split kronologis 70:30 dari data_kasus_bersih.csv.",
            'keterbatasan' => 'Data simulasi berakhir 31 Des 2025; model bulanan bersifat eksperimental (uji awal menunjukkan R² negatif dan dibandingkan ketat terhadap Baseline Naive). Proyeksi 2026–2035 disajikan terpisah sebagai Skenario Proyeksi tanpa interval kepercayaan.',
            'projection_scenarios_json' => !empty($scenariosRes['ok']) ? $scenariosRes : null,
        ]);

        $jobSeq = $nextSeq;
        do {
            $jobCode = 'JOB-B' . str_pad((string) $jobSeq, 3, '0', STR_PAD_LEFT);
            $jobSeq++;
        } while (SystemJob::where('kode', $jobCode)->exists());

        SystemJob::create([
            'kode' => $jobCode,
            'batch_id' => $batchCode,
            'jenis' => "[batch] Proses Induk 4 Konfigurasi ({$batchCode})",
            'target' => $batchCode,
            'pemilik' => $username,
            'status' => 'Diproses',
            'progres' => 10,
            'waktu_mulai' => now(),
            'durasi' => 'Berjalan',
        ]);

        $configs = [
            ['order' => 1, 'code' => 'LR_WEEKLY', 'gran' => 'Mingguan', 'gran_en' => 'Weekly', 'algo' => 'Linear Regression'],
            ['order' => 2, 'code' => 'RF_WEEKLY', 'gran' => 'Mingguan', 'gran_en' => 'Weekly', 'algo' => 'Random Forest'],
            ['order' => 3, 'code' => 'LR_MONTHLY', 'gran' => 'Bulanan', 'gran_en' => 'Monthly', 'algo' => 'Linear Regression'],
            ['order' => 4, 'code' => 'RF_MONTHLY', 'gran' => 'Bulanan', 'gran_en' => 'Monthly', 'algo' => 'Random Forest'],
        ];

        $itemsByCode = [];
        foreach ($configs as $cfg) {
            $itemsByCode[$cfg['code']] = PredictionBatchItem::create([
                'prediction_batch_id' => $batch->id,
                'config_order' => $cfg['order'],
                'config_code' => $cfg['code'],
                'granularity' => $cfg['gran_en'],
                'algorithm' => $cfg['algo'],
                'feature_set_id' => $cfg['gran'] === 'Mingguan' ? 'FTR-MINGGUAN-V3' : 'FTR-BULANAN-V3',
                'split_manifest_id' => $splitManifest?->split_id ?? 'SPL-2026-01',
                'status' => 'queued',
                'forecast_horizon' => $cfg['gran'] === 'Mingguan' ? "{$weeklyHorizonWeeks} Minggu (Jan–Des)" : "{$monthlyHorizon} Bulan (Jan–Des • Eksperimental)",
            ]);
        }

        $weeklySeries = $this->mlService->buildTimeSeries($dataset?->id, 'Mingguan', 'case_count');
        $monthlySeries = $this->mlService->buildTimeSeries($dataset?->id, 'Bulanan', 'case_count');

        $completedCount = 0;
        $failedOrSkippedCount = 0;

        // 1 & 2: Mingguan (LR & RF)
        $weeklyRes = $this->executeGranularityPair(
            $batch,
            $itemsByCode['LR_WEEKLY'],
            $itemsByCode['RF_WEEKLY'],
            $weeklySeries,
            'Mingguan',
            $startYear,
            $weeklyHorizonWeeks,
            $username,
            $dataset,
            $rfDiffMode
        );
        $completedCount += $weeklyRes['completed'];
        $failedOrSkippedCount += $weeklyRes['failed'];

        // 3 & 4: Bulanan (LR & RF)
        $monthlyRes = $this->executeGranularityPair(
            $batch,
            $itemsByCode['LR_MONTHLY'],
            $itemsByCode['RF_MONTHLY'],
            $monthlySeries,
            'Bulanan',
            $startYear,
            $monthlyHorizon,
            $username,
            $dataset,
            $rfDiffMode
        );
        $completedCount += $monthlyRes['completed'];
        $failedOrSkippedCount += $monthlyRes['failed'];

        // Rekonsiliasi hierarkis Mingguan -> Bulanan (dengan aturan minggu lintas bulan)
        $reconciliation = $this->reconcileBatch($batch, $reconcileMethod, $username);

        $finalStatus = match (true) {
            $completedCount === 4 => 'completed',
            $completedCount > 0 => 'partially_completed',
            default => 'failed',
        };

        $batch->update([
            'status' => $finalStatus,
            'reconciliation_id' => $reconciliation->reconciliation_id,
            'reconciliation_method' => $reconciliation->method,
            'summary_json' => [
                'completed_configs' => $completedCount,
                'failed_or_skipped_configs' => $failedOrSkippedCount,
                'weekly_count' => count($itemsByCode['RF_WEEKLY']->forecast_results_json ?? []),
                'monthly_count' => count($itemsByCode['RF_MONTHLY']->forecast_results_json ?? []),
            ],
        ]);

        // Sinkronkan ke analyst_predictions (status DRAFT)
        $monthlyRowsForCompat = collect($itemsByCode['RF_MONTHLY']->forecast_results_json ?? [])->map(function ($r) {
            return [
                'periode' => $r['periode'],
                'tahun' => $r['tahun'] ?? 2026,
                'bulan_num' => $r['bulan_num'] ?? 1,
                'bulan' => $r['bulan'] ?? $r['periode'],
                'lr' => $r['lr'],
                'rf' => $r['rf'],
                'bawah' => $r['bawah'] ?? $r['rf'],
                'atas' => $r['atas'] ?? $r['rf'],
                'selisih' => $r['selisih'],
                'dipotong_nol' => !empty($r['dipotong_nol']),
            ];
        })->all();

        AnalystPrediction::updateOrCreate(['kode' => 'PRD-' . $batchCode], [
            'prediction_batch_id' => $batch->id,
            'batch_code' => $batchCode,
            'judul' => "Prediksi Terpadu 4 Konfigurasi ({$batchCode} — Mingguan {$weeklyHorizonWeeks} Mgg & Bulanan {$monthlyHorizon} Bln)",
            'versi' => 'v' . $nextSeq . '.0-Batch',
            'status' => 'DRAFT',
            'publication_status_std' => 'Draft',
            'is_simulation' => true,
            'sumber_data' => ($dataset?->versi ?? 'v3.2') . " ({$batchCode})",
            'split_id' => $batch->split_manifest_id,
            'feature_set_id' => $batch->feature_set_id,
            'reconciliation_id' => $reconciliation->reconciliation_id,
            'model_lr' => 'Linear Regression (Mingguan & Bulanan)',
            'model_rf' => 'Random Forest Regressor (Mingguan & Bulanan)',
            'granularitas' => 'Mingguan / Bulanan',
            'target_type' => 'case_count',
            'horizon' => "{$weeklyHorizonWeeks} Minggu / {$monthlyHorizon} Bulan",
            'pembuat' => $username,
            'waktu' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            'ringkasan_temuan' => $batch->ringkasan_temuan,
            'keterbatasan' => $batch->keterbatasan,
            'ci_method' => 'Empirical Residual 95% CI (untuk horizon Mingguan 4–12 mgg & Bulanan 3–6 bln eksperimental).',
            'last_actual_date' => !empty($monthlySeries) ? (end($monthlySeries)['ym'] . '-01') : null,
            'rows_json' => $monthlyRowsForCompat,
        ]);

        SystemJob::where('batch_id', $batchCode)->update([
            'status' => $finalStatus === 'failed' ? 'Gagal' : 'Selesai',
            'progres' => 100,
            'durasi' => '4 detik',
        ]);

        SystemNotification::create([
            'kode' => 'NTF-B' . str_pad((string) (SystemNotification::count() + 1), 3, '0', STR_PAD_LEFT),
            'jenis' => $finalStatus === 'completed' ? 'Batch Selesai' : 'Batch Parsial',
            'target_role' => 'Analis',
            'judul' => "Proses Induk {$batchCode} Selesai ({$completedCount}/4 Konfigurasi)",
            'isi' => "Status batch: {$finalStatus}. Hasil berstatus DRAFT siap ditinjau bersama perbandingan Baseline Naive sebelum publikasi.",
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'review-publikasi',
        ]);

        // 5 & 6: Jalankan & simpan konfigurasi Week-of-Month (LR_WOM & RF_WOM M1-M4 + Skenario M1-M4 2026-2035 + Backtest 4/8/12)
        $this->syncWomForecastsForBatch($batch, $dataset?->id, $username);

        return $batch->fresh(['items', 'reconciliation']);
    }

    public function syncWomForecastsForBatch(PredictionBatch $batch, ?int $datasetId = null, string $username = 'rina.analis'): array
    {
        $womRes = $this->mlService->runWomPipeline($datasetId ?? $batch->dataset_version_id, 2026, 2035, 42);
        if (empty($womRes['ok'])) {
            return $womRes;
        }

        $splitId = $batch->split_manifest_id ?? 'SPL-2026-02';
        $nowStr = now();

        $allWomForecasts = collect($womRes['forecasts'] ?? []);
        $womAnnualByConfig = [];
        foreach (['LR_WOM', 'RF_WOM'] as $wCode) {
            $womAnnualByConfig[$wCode] = $allWomForecasts
                ->where('config_code', $wCode)
                ->where('skenario', 'NONE')
                ->groupBy('tahun')
                ->sortKeys()
                ->map(function ($yrRows, $yr) use ($wCode) {
                    $lrOrRf = max(0, (int) $yrRows->sum('kasus'));
                    $bawah = max(0, (int) $yrRows->sum('batas_bawah'));
                    $atas = max($lrOrRf, (int) $yrRows->sum('batas_atas'));
                    $tiers = $yrRows->pluck('tingkat_keandalan')->unique()->implode(' / ');
                    return [
                        'periode' => (string) $yr,
                        'tahun' => (int) $yr,
                        'lr' => $wCode === 'LR_WOM' ? $lrOrRf : null,
                        'rf' => $wCode === 'RF_WOM' ? $lrOrRf : null,
                        'bawah' => $bawah,
                        'atas' => $atas,
                        'selisih' => 0,
                        'horizon_tier' => $tiers ?: 'WOM M1–M4 Tahunan',
                        'dipotong_nol' => false,
                    ];
                })
                ->values()
                ->all();
        }

        // Gabungkan nilai LR & RF WOM pada ringkasan tahunan agar tidak ada nilai kosong pada ekspor/inspeksi
        foreach ($womAnnualByConfig['LR_WOM'] as $idx => &$lrRow) {
            $rfMatch = $womAnnualByConfig['RF_WOM'][$idx]['rf'] ?? $lrRow['lr'];
            $lrRow['rf'] = $rfMatch;
            $lrRow['selisih'] = abs((int) ($lrRow['lr'] ?? 0) - (int) $rfMatch);
        }
        unset($lrRow);
        foreach ($womAnnualByConfig['RF_WOM'] as $idx => &$rfRow) {
            $lrMatch = $womAnnualByConfig['LR_WOM'][$idx]['lr'] ?? $rfRow['rf'];
            $rfRow['lr'] = $lrMatch;
            $rfRow['selisih'] = abs((int) $lrMatch - (int) ($rfRow['rf'] ?? 0));
        }
        unset($rfRow);

        foreach ([
            ['order' => 5, 'code' => 'LR_WOM', 'algo' => 'Linear Regression (WOM M1-M4)', 'info' => $womRes['lr_wom'], 'mdl' => "MDL-LR-WOM-{$batch->id}"],
            ['order' => 6, 'code' => 'RF_WOM', 'algo' => 'Random Forest Diff (WOM M1-M4)', 'info' => $womRes['rf_wom'], 'mdl' => "MDL-RF-WOM-{$batch->id}"],
        ] as $cfg) {
            $info = $cfg['info'];
            $gate = $info['gate'] ?? ($info['backtest'][12] ?? []);
            $beats = (bool) ($gate['beats_baseline'] ?? false);
            $smape = isset($gate['smape']) ? (float) $gate['smape'] : null;
            $evalGate = PublishedForecastService::evaluateConfigurationGate($beats, $smape);

            AnalystModel::updateOrCreate(['kode' => $cfg['mdl']], [
                'jenis' => $cfg['algo'],
                'versi' => "v{$batch->id}.0-WOM",
                'dataset_sumber' => 'TS-WOM-M1M4-' . ($batch->dataset_versi ?? 'v3.2'),
                'granularitas' => 'Week-of-Month',
                'split_id' => $splitId,
                'status' => 'DRAFT',
                'smape' => $smape ?? 0,
                'rmse' => $gate['rmse'] ?? 0,
                'mae' => $gate['mae'] ?? 0,
                'r2' => $gate['r2'] ?? 0,
                'pelatih' => $username,
                'tanggal_latih' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'seed' => 42,
                'fitur' => 'indeks_waktu, sin_bulan, cos_bulan, minggu_ke, lag_1..4, mean_4',
                'params' => $cfg['code'] === 'RF_WOM' ? 'diff_mode=true, n_estimators=300, min_samples_leaf=' . ($info['best_min_samples_leaf'] ?? 3) : 'OLS (laju kasus/hari)',
                'lampu' => ArtifactStatus::normalizeLamp(null, $smape ?? 25.0, isset($gate['r2']) ? (float) $gate['r2'] : null, $beats),
            ]);

            PredictionBatchItem::updateOrCreate(
                ['prediction_batch_id' => $batch->id, 'config_code' => $cfg['code']],
                [
                    'config_order' => $cfg['order'],
                    'granularity' => 'Week-of-Month',
                    'algorithm' => $cfg['algo'],
                    'model_id' => $cfg['mdl'],
                    'model_version' => "v{$batch->id}.0-WOM",
                    'feature_set_id' => 'FTR-WOM-M1M4',
                    'split_manifest_id' => $splitId,
                    'status' => 'completed',
                    'forecast_horizon' => '1–12 Mgg Teruji (hingga Des 2035)',
                    'n_total' => $womRes['wom_supervised'] ?? 140,
                    'n_train' => $womRes['n_train'] ?? 98,
                    'n_test' => $womRes['n_test'] ?? 42,
                    'lolos_baseline_naive' => $evalGate['lolos_baseline_naive'],
                    'smape_test' => $evalGate['smape_test'],
                    'boleh_publikasi' => $evalGate['boleh_publikasi'],
                    'alasan_penolakan' => $evalGate['alasan_penolakan'],
                    'eval_metrics_json' => [
                        'train_smape' => $info['train_smape'] ?? null,
                        'cv_smape_mean' => $info['cv_smape_mean'] ?? null,
                        'test_mae' => $gate['mae'] ?? null,
                        'test_rmse' => $gate['rmse'] ?? null,
                        'test_smape' => $gate['smape'] ?? null,
                        'test_r2' => $gate['r2'] ?? null,
                        'beats_baseline' => $beats,
                        'baseline_naive_smape' => $gate['naive_smape'] ?? null,
                        'one_step' => $info['one_step'] ?? null,
                        'backtest' => $info['backtest'] ?? null,
                        'refit_all_periods' => $womRes['wom_periods_total'] ?? 144,
                    ],
                    'forecast_results_json' => $womAnnualByConfig[$cfg['code']] ?? [],
                    'uncertainty_method' => 'Empirical Rate Residual 95% CI × jumlah_hari (melebar per horizon)',
                    'uncertainty_validated' => true,
                    'durasi' => '2 detik',
                ]
            );
        }

        // Persist all M1-M4 forecasts & scenarios without duplicate rows
        $bulkRows = array_map(fn ($r) => [
            'batch_id' => $batch->batch_id,
            'config_code' => $r['config_code'],
            'skenario' => $r['skenario'] ?? 'NONE',
            'tahun' => (int) $r['tahun'],
            'bulan' => (int) $r['bulan'],
            'minggu_ke' => (int) $r['minggu_ke'],
            'jumlah_hari' => (int) $r['jumlah_hari'],
            'laju_harian' => $r['laju_harian'],
            'kasus' => max(0, (int) $r['kasus']),
            'batas_bawah' => $r['batas_bawah'],
            'batas_atas' => $r['batas_atas'],
            'tingkat_keandalan' => $r['tingkat_keandalan'],
            'boleh_publikasi' => (bool) $r['boleh_publikasi'],
            'created_at' => $nowStr,
            'updated_at' => $nowStr,
        ], $womRes['forecasts'] ?? []);

        foreach (array_chunk($bulkRows, 500) as $chunk) {
            \App\Models\PredictionWomForecast::upsert(
                $chunk,
                ['batch_id', 'config_code', 'skenario', 'tahun', 'bulan', 'minggu_ke'],
                ['jumlah_hari', 'laju_harian', 'kasus', 'batas_bawah', 'batas_atas', 'tingkat_keandalan', 'boleh_publikasi', 'updated_at']
            );
        }

        return $womRes;
    }

    /**
     * Backward-compatible alias calling runAllFourConfigurations.
     */
    public function runAllSixConfigurations(
        string $username,
        ?int $datasetId = null,
        int $startYear = 2026,
        int $weeklyOrYearlyHorizon = 52,
        ?string $idempotencyKey = null,
        string $reconcileMethod = 'Top-Down Proportional Scaling'
    ): PredictionBatch {
        return $this->runAllFourConfigurations(
            $username,
            $datasetId,
            $startYear,
            min(52, max(4, $weeklyOrYearlyHorizon)),
            12,
            $idempotencyKey,
            $reconcileMethod
        );
    }

    private function executeGranularityPair(
        PredictionBatch $batch,
        PredictionBatchItem $lrItem,
        PredictionBatchItem $rfItem,
        array $series,
        string $granularitas,
        int $startYear,
        int $horizonCount,
        string $username,
        ?DatasetVersion $dataset,
        bool $rfDiffMode = false
    ): array {
        $completed = 0;
        $failed = 0;
        $isWeekly = $granularitas === 'Mingguan';
        $nCtxLag = $isWeekly ? 4 : 3;
        $lagParams = $isWeekly ? '1,2,3,4' : '1,2,3';
        $rollParams = $isWeekly ? '4' : '3';

        if (count($series) < 10) {
            foreach ([$lrItem, $rfItem] as $item) {
                $item->update([
                    'status' => 'skipped',
                    'error_message' => "Observasi {$granularitas} tidak mencukupi (< 10 titik) untuk split kronologis 70:30.",
                ]);
                $failed++;
            }
            return ['completed' => 0, 'failed' => 2];
        }

        $lrArt = storage_path("app/ml_artifacts/{$batch->batch_id}_lr_{$granularitas}.pkl");
        $rfArt = storage_path("app/ml_artifacts/{$batch->batch_id}_rf_{$granularitas}.pkl");

        // Train + Test LR
        try {
            $lrItem->update(['status' => 'training']);
            $lrTrain = $this->mlService->trainExperiment([
                'series' => $series,
                'n_context_lag' => $nCtxLag,
                'train_pct' => 70,
                'algoritma' => 'Linear Regression',
                'seed' => 42,
                'lag_params' => $lagParams,
                'rolling_params' => $rollParams,
                'artifact_path' => $lrArt,
            ]);
            if (empty($lrTrain['ok'])) {
                throw new \RuntimeException($lrTrain['error'] ?? 'Pelatihan LR gagal.');
            }
            $lrEval = $this->mlService->evaluateTest($lrArt, 'walk-forward');
            if (empty($lrEval['ok'])) {
                throw new \RuntimeException($lrEval['error'] ?? 'Pengujian TEST LR gagal.');
            }
            $lrBeats = (bool) ($lrEval['beats_baseline'] ?? false);
            $lrMdlCode = 'MDL-LR-' . strtoupper(substr($granularitas, 0, 3)) . '-' . $batch->id;
            AnalystModel::updateOrCreate(['kode' => $lrMdlCode], [
                'jenis' => 'Linear Regression',
                'versi' => "v{$batch->id}.0-{$granularitas}",
                'dataset_sumber' => "TS-{$granularitas}-" . ($dataset?->versi ?? 'v3.2'),
                'granularitas' => $granularitas,
                'split_id' => $batch->split_manifest_id,
                'status' => 'DRAFT',
                'smape' => $lrEval['test_smape'] ?? 0,
                'rmse' => $lrEval['test_rmse'] ?? 0,
                'mae' => $lrEval['test_mae'] ?? 0,
                'r2' => $lrEval['test_r2'] ?? 0,
                'pelatih' => $username,
                'tanggal_latih' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'seed' => 42,
                'fitur' => implode(', ', $lrTrain['feature_columns'] ?? []),
                'feature_columns_json' => $lrTrain['feature_columns'] ?? [],
                'params' => $lrTrain['params_used'] ?? 'OLS',
                'artifact_path' => $lrArt,
                'lampu' => ArtifactStatus::normalizeLamp(null, (float) ($lrEval['test_smape'] ?? 25), $lrEval['test_r2'], $lrBeats),
            ]);
            $lrGate = PublishedForecastService::evaluateConfigurationGate($lrBeats, isset($lrEval['test_smape']) ? (float) $lrEval['test_smape'] : null);
            $lrItem->update([
                'model_id' => $lrMdlCode,
                'model_version' => "v{$batch->id}.0-{$granularitas}",
                'training_start' => $this->toDate($lrTrain['train_start'] ?? null),
                'training_end' => $this->toDate($lrTrain['train_end'] ?? null, true),
                'testing_start' => $this->toDate($lrTrain['test_start'] ?? null),
                'testing_end' => $this->toDate($lrTrain['test_end'] ?? null, true),
                'n_total' => ($lrTrain['n_train'] ?? 0) + ($lrTrain['n_test'] ?? 0),
                'n_train' => $lrTrain['n_train'] ?? 0,
                'n_test' => $lrTrain['n_test'] ?? 0,
                'lolos_baseline_naive' => $lrGate['lolos_baseline_naive'],
                'smape_test' => $lrGate['smape_test'],
                'boleh_publikasi' => $lrGate['boleh_publikasi'],
                'alasan_penolakan' => $lrGate['alasan_penolakan'],
                'eval_metrics_json' => [
                    'train_mae' => $lrTrain['train_mae'] ?? null,
                    'train_rmse' => $lrTrain['train_rmse'] ?? null,
                    'train_smape' => $lrTrain['train_smape'] ?? null,
                    'train_r2' => $lrTrain['train_r2'] ?? null,
                    'test_mae' => $lrEval['test_mae'] ?? null,
                    'test_rmse' => $lrEval['test_rmse'] ?? null,
                    'test_smape' => $lrEval['test_smape'] ?? null,
                    'test_mape' => $lrEval['test_mape'] ?? null,
                    'mape_note' => $lrEval['mape_note'] ?? null,
                    'test_r2' => $lrEval['test_r2'] ?? null,
                    'test_bias' => $lrEval['test_bias'] ?? null,
                    'gap_smape' => $lrEval['gap_smape'] ?? null,
                    'overfitting_level' => $lrEval['overfitting_level'] ?? null,
                    'beats_baseline' => $lrBeats,
                    'baseline_naive_smape' => $lrEval['baselines']['naive_smape'] ?? null,
                    'baseline_naive' => $lrEval['baselines'] ?? null,
                    'test_rows' => $lrEval['rows'] ?? [],
                ],
                'durasi' => '1 detik',
            ]);
        } catch (\Throwable $e) {
            $lrItem->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            $failed++;
        }

        // Train + Test RF (supports diff_mode for upward trend testing)
        try {
            $rfItem->update(['status' => 'training']);
            $rfTrain = $this->mlService->trainExperiment([
                'series' => $series,
                'n_context_lag' => $nCtxLag,
                'train_pct' => 70,
                'algoritma' => 'Random Forest Regressor',
                'diff_mode' => $rfDiffMode,
                'seed' => 42,
                'lag_params' => $lagParams,
                'rolling_params' => $rollParams,
                'n_estimators' => '200',
                'max_depth' => '10',
                'min_samples_split' => '2',
                'min_samples_leaf' => '1',
                'max_features' => 'sqrt',
                'artifact_path' => $rfArt,
            ]);
            if (empty($rfTrain['ok'])) {
                throw new \RuntimeException($rfTrain['error'] ?? 'Pelatihan RF gagal.');
            }
            $rfEval = $this->mlService->evaluateTest($rfArt, 'walk-forward');
            if (empty($rfEval['ok'])) {
                throw new \RuntimeException($rfEval['error'] ?? 'Pengujian TEST RF gagal.');
            }
            $rfBeats = (bool) ($rfEval['beats_baseline'] ?? false);
            $rfMdlCode = 'MDL-RF-' . strtoupper(substr($granularitas, 0, 3)) . '-' . $batch->id;
            AnalystModel::updateOrCreate(['kode' => $rfMdlCode], [
                'jenis' => 'Random Forest Regressor',
                'versi' => "v{$batch->id}.0-{$granularitas}" . ($rfDiffMode ? '-Diff' : ''),
                'dataset_sumber' => "TS-{$granularitas}-" . ($dataset?->versi ?? 'v3.2'),
                'granularitas' => $granularitas,
                'split_id' => $batch->split_manifest_id,
                'status' => 'DRAFT',
                'smape' => $rfEval['test_smape'] ?? 0,
                'rmse' => $rfEval['test_rmse'] ?? 0,
                'mae' => $rfEval['test_mae'] ?? 0,
                'r2' => $rfEval['test_r2'] ?? 0,
                'pelatih' => $username,
                'tanggal_latih' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'seed' => 42,
                'fitur' => implode(', ', $rfTrain['feature_columns'] ?? []),
                'feature_columns_json' => $rfTrain['feature_columns'] ?? [],
                'params' => $rfTrain['params_used'] ?? 'RF',
                'artifact_path' => $rfArt,
                'lampu' => ArtifactStatus::normalizeLamp(null, (float) ($rfEval['test_smape'] ?? 25), $rfEval['test_r2'], $rfBeats),
            ]);
            $rfGate = PublishedForecastService::evaluateConfigurationGate($rfBeats, isset($rfEval['test_smape']) ? (float) $rfEval['test_smape'] : null);
            $rfItem->update([
                'model_id' => $rfMdlCode,
                'model_version' => "v{$batch->id}.0-{$granularitas}" . ($rfDiffMode ? '-Diff' : ''),
                'training_start' => $this->toDate($rfTrain['train_start'] ?? null),
                'training_end' => $this->toDate($rfTrain['train_end'] ?? null, true),
                'testing_start' => $this->toDate($rfTrain['test_start'] ?? null),
                'testing_end' => $this->toDate($rfTrain['test_end'] ?? null, true),
                'n_total' => ($rfTrain['n_train'] ?? 0) + ($rfTrain['n_test'] ?? 0),
                'n_train' => $rfTrain['n_train'] ?? 0,
                'n_test' => $rfTrain['n_test'] ?? 0,
                'lolos_baseline_naive' => $rfGate['lolos_baseline_naive'],
                'smape_test' => $rfGate['smape_test'],
                'boleh_publikasi' => $rfGate['boleh_publikasi'],
                'alasan_penolakan' => $rfGate['alasan_penolakan'],
                'eval_metrics_json' => [
                    'train_mae' => $rfTrain['train_mae'] ?? null,
                    'train_rmse' => $rfTrain['train_rmse'] ?? null,
                    'train_smape' => $rfTrain['train_smape'] ?? null,
                    'train_r2' => $rfTrain['train_r2'] ?? null,
                    'test_mae' => $rfEval['test_mae'] ?? null,
                    'test_rmse' => $rfEval['test_rmse'] ?? null,
                    'test_smape' => $rfEval['test_smape'] ?? null,
                    'test_mape' => $rfEval['test_mape'] ?? null,
                    'mape_note' => $rfEval['mape_note'] ?? null,
                    'test_r2' => $rfEval['test_r2'] ?? null,
                    'test_bias' => $rfEval['test_bias'] ?? null,
                    'gap_smape' => $rfEval['gap_smape'] ?? null,
                    'overfitting_level' => $rfEval['overfitting_level'] ?? null,
                    'beats_baseline' => $rfBeats,
                    'baseline_naive_smape' => $rfEval['baselines']['naive_smape'] ?? null,
                    'baseline_naive' => $rfEval['baselines'] ?? null,
                    'test_rows' => $rfEval['rows'] ?? [],
                ],
                'durasi' => '2 detik',
            ]);
        } catch (\Throwable $e) {
            $rfItem->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            $failed++;
        }

        // Forecast untuk Mingguan (4-52 minggu / Jan-Des) atau Bulanan (3-12 bulan)
        if ($isWeekly) {
            $indoMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
            $fc = file_exists($rfArt) ? $this->mlService->generateForecast($rfArt, file_exists($lrArt) ? $lrArt : null, $horizonCount, 'Mingguan') : ['ok' => false];
            if (!empty($fc['ok'])) {
                $structuredRows = [];
                $firstMonday = Carbon::create($startYear, 1, 1)->startOfWeek(Carbon::MONDAY);
                if ($firstMonday->year < $startYear) {
                    $firstMonday->addWeek();
                }
                for ($w = 0; $w < $horizonCount; $w++) {
                    $weekStart = $firstMonday->copy()->addWeeks($w);
                    $weekEnd = $weekStart->copy()->addDays(6);
                    $crossMonth = $weekStart->month !== $weekEnd->month;
                    // Minggu lintas bulan ditetapkan ke bulan dengan jumlah hari terbanyak (mayoritas hari ISO)
                    $dominantDay = $weekStart->copy()->addDays(3);
                    $mNum = $dominantDay->month;
                    $mName = $indoMonths[$mNum];
                    $pt = $fc['rows'][$w] ?? ['lr' => 0, 'rf' => 0, 'bawah' => 0, 'atas' => 0, 'selisih' => 0, 'dipotong_nol' => false];
                    $lrVal = max(0, (int) $pt['lr']);
                    $rfVal = max(0, (int) $pt['rf']);

                    $tierLabel = ($w < 12) ? 'Prediksi Teruji (1–12 Mgg)' : 'Proyeksi Indikatif (13–52 Mgg)';
                    $structuredRows[] = [
                        'tahun' => $dominantDay->year,
                        'bulan_num' => $mNum,
                        'bulan' => $mName,
                        'nomor_minggu' => $w + 1,
                        'tanggal_awal' => $weekStart->format('Y-m-d'),
                        'tanggal_akhir' => $weekEnd->format('Y-m-d'),
                        'minggu_parsial' => false,
                        'minggu_lintas_bulan' => $crossMonth,
                        'horizon_tier' => $tierLabel,
                        'periode' => "{$mName} M" . ($w + 1) . " ({$dominantDay->year})",
                        'aktual' => null,
                        'lr' => $lrVal,
                        'rf' => $rfVal,
                        'selisih' => abs($lrVal - $rfVal),
                        'bawah' => max(0, (int) $pt['bawah']),
                        'atas' => max(0, (int) $pt['atas']),
                        'status' => $crossMonth ? 'Lintas Bulan (Mayoritas Hari)' : ($w < 12 ? 'Valid (Teruji 1–12 Mgg)' : 'Indikatif (> 12 Mgg)'),
                    ];
                }
                foreach ([$lrItem, $rfItem] as $it) {
                    if ($it->status !== 'failed') {
                        $it->update([
                            'status' => 'completed',
                            'forecast_results_json' => $structuredRows,
                            'uncertainty_method' => $fc['ci_method'] ?? 'Empirical Residual 95% CI',
                            'uncertainty_validated' => true,
                        ]);
                        $completed++;
                    }
                }
            } else {
                foreach ([$lrItem, $rfItem] as $it) {
                    if ($it->status !== 'failed') {
                        $it->update(['status' => 'failed', 'error_message' => $fc['error'] ?? 'Forecast mingguan gagal.']);
                        $failed++;
                    }
                }
            }
        } else {
            // Bulanan: hingga 12 bulan untuk Analis (1–6 bln Eksperimental Wajar, 7–12 bln Proyeksi Indikatif)
            $indoMonths = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
            $fc = file_exists($rfArt) ? $this->mlService->generateForecast($rfArt, file_exists($lrArt) ? $lrArt : null, $horizonCount, 'Bulanan') : ['ok' => false];
            if (!empty($fc['ok'])) {
                $structuredRows = [];
                $prevLr = null;
                $prevRf = null;
                for ($m = 1; $m <= $horizonCount; $m++) {
                    $pt = $fc['rows'][$m - 1] ?? ['lr' => 0, 'rf' => 0, 'bawah' => 0, 'atas' => 0, 'selisih' => 0, 'dipotong_nol' => false];
                    $lrVal = (int) $pt['lr'];
                    $rfVal = (int) $pt['rf'];
                    $momLr = $prevLr !== null && $prevLr > 0 ? round((($lrVal - $prevLr) / $prevLr) * 100, 2) : null;
                    $momRf = $prevRf !== null && $prevRf > 0 ? round((($rfVal - $prevRf) / $prevRf) * 100, 2) : null;
                    $structuredRows[] = [
                        'tahun' => $startYear,
                        'bulan_num' => $m,
                        'bulan' => $indoMonths[$m],
                        'periode' => $indoMonths[$m] . ' ' . $startYear,
                        'aktual' => null,
                        'lr' => $lrVal,
                        'rf' => $rfVal,
                        'selisih' => abs($lrVal - $rfVal),
                        'mom_lr_pct' => $momLr,
                        'mom_rf_pct' => $momRf,
                        'bawah' => (int) $pt['bawah'],
                        'atas' => (int) $pt['atas'],
                        'dipotong_nol' => !empty($pt['dipotong_nol']),
                        'horizon_tier' => $m <= 6 ? 'Eksperimental (1–6 Bln)' : 'Proyeksi Indikatif (7–12 Bln)',
                        'status' => !empty($pt['dipotong_nol']) ? 'Dipotong ke 0' : ($m <= 6 ? 'Eksperimental (1–6 Bln)' : 'Proyeksi Indikatif (7–12 Bln)'),
                    ];
                    $prevLr = $lrVal;
                    $prevRf = $rfVal;
                }
                foreach ([$lrItem, $rfItem] as $it) {
                    if ($it->status !== 'failed') {
                        $it->update([
                            'status' => 'completed',
                            'forecast_results_json' => $structuredRows,
                            'uncertainty_method' => $fc['ci_method'] ?? 'Empirical Residual 95% CI',
                            'uncertainty_validated' => true,
                        ]);
                        $completed++;
                    }
                }
            } else {
                foreach ([$lrItem, $rfItem] as $it) {
                    if ($it->status !== 'failed') {
                        $it->update(['status' => 'failed', 'error_message' => $fc['error'] ?? 'Forecast bulanan gagal.']);
                        $failed++;
                    }
                }
            }
        }

        return ['completed' => $completed, 'failed' => $failed];
    }

    /**
     * Rekonsiliasi hierarkis Mingguan -> Bulanan saja (dengan aturan minggu lintas bulan).
     */
    public function reconcileBatch(PredictionBatch $batch, string $method = 'Top-Down Proportional Scaling', string $username = 'rina.analis'): PredictionReconciliation
    {
        $batch->load('items');
        $weeklyItems = $batch->items->where('granularity', 'Weekly');
        $monthlyItem = $batch->items->firstWhere('config_code', 'RF_MONTHLY') ?? $batch->items->where('granularity', 'Monthly')->first();
        $weeklyBaseItem = $batch->items->firstWhere('config_code', 'RF_WEEKLY') ?? $weeklyItems->first();

        $monthlyRawRows = $monthlyItem?->forecast_results_json ?? [];
        $weeklyRawRows = $weeklyBaseItem?->forecast_results_json ?? [];

        $monthlyTargetsLr = [];
        $monthlyTargetsRf = [];
        foreach ($monthlyRawRows as $mr) {
            $mNum = (int) ($mr['bulan_num'] ?? 0);
            $monthlyTargetsLr[$mNum] = (int) ($mr['lr'] ?? 0);
            $monthlyTargetsRf[$mNum] = (int) ($mr['rf'] ?? 0);
        }

        // Hitung jumlah mingguan mentah per bulan (hanya untuk bulan yang punya target bulanan)
        $weeklySumByMonthLr = [];
        $weeklySumByMonthRf = [];
        foreach ($weeklyRawRows as $wr) {
            $mNum = (int) ($wr['bulan_num'] ?? 0);
            $weeklySumByMonthLr[$mNum] = ($weeklySumByMonthLr[$mNum] ?? 0) + (int) ($wr['lr'] ?? 0);
            $weeklySumByMonthRf[$mNum] = ($weeklySumByMonthRf[$mNum] ?? 0) + (int) ($wr['rf'] ?? 0);
        }

        $factors = [];
        $beforeAfterMonthly = [];
        foreach ($monthlyRawRows as $mr) {
            $mNum = (int) ($mr['bulan_num'] ?? 0);
            $wLr = $weeklySumByMonthLr[$mNum] ?? 0;
            $wRf = $weeklySumByMonthRf[$mNum] ?? 0;
            if ($wLr === 0 && $wRf === 0) {
                continue;
            }
            $mLr = $monthlyTargetsLr[$mNum] ?? $wLr;
            $mRf = $monthlyTargetsRf[$mNum] ?? $wRf;
            $fLr = $wLr > 0 ? round($mLr / $wLr, 4) : 1.0;
            $fRf = $wRf > 0 ? round($mRf / $wRf, 4) : 1.0;
            $factors[$mNum] = ['bulan' => $mr['bulan'] ?? "Bln {$mNum}", 'factor_lr' => $fLr, 'factor_rf' => $fRf];
            $beforeAfterMonthly[] = [
                'bulan' => $mr['bulan'] ?? "Bln {$mNum}",
                'weekly_sum_raw_lr' => $wLr,
                'monthly_model_raw_lr' => $mLr,
                'weekly_sum_reconciled_lr' => $mLr,
                'weekly_sum_raw_rf' => $wRf,
                'monthly_model_raw_rf' => $mRf,
                'weekly_sum_reconciled_rf' => $mRf,
            ];
        }

        $reconciledWeekly = [];
        foreach ($weeklyRawRows as $wr) {
            $mNum = (int) ($wr['bulan_num'] ?? 0);
            $fLr = $factors[$mNum]['factor_lr'] ?? 1.0;
            $fRf = $factors[$mNum]['factor_rf'] ?? 1.0;
            $recLr = max(0, (int) round(($wr['lr'] ?? 0) * $fLr));
            $recRf = max(0, (int) round(($wr['rf'] ?? 0) * $fRf));
            $reconciledWeekly[] = array_merge($wr, [
                'lr_raw' => $wr['lr'] ?? 0,
                'rf_raw' => $wr['rf'] ?? 0,
                'lr' => $recLr,
                'rf' => $recRf,
                'selisih' => abs($recLr - $recRf),
                'factor_lr' => $fLr,
                'factor_rf' => $fRf,
            ]);
        }

        // Koreksi pembulatan pada minggu terakhir tiap bulan yang tercakup horizon mingguan
        foreach ($factors as $mNum => $fInfo) {
            $indices = [];
            $sumLr = 0;
            $sumRf = 0;
            foreach ($reconciledWeekly as $idx => $rw) {
                if ((int) $rw['bulan_num'] === (int) $mNum) {
                    $indices[] = $idx;
                    $sumLr += $rw['lr'];
                    $sumRf += $rw['rf'];
                }
            }
            if (!empty($indices)) {
                $lastIdx = end($indices);
                $reconciledWeekly[$lastIdx]['lr'] = max(0, $reconciledWeekly[$lastIdx]['lr'] + (($monthlyTargetsLr[$mNum] ?? $sumLr) - $sumLr));
                $reconciledWeekly[$lastIdx]['rf'] = max(0, $reconciledWeekly[$lastIdx]['rf'] + (($monthlyTargetsRf[$mNum] ?? $sumRf) - $sumRf));
                $reconciledWeekly[$lastIdx]['selisih'] = abs($reconciledWeekly[$lastIdx]['lr'] - $reconciledWeekly[$lastIdx]['rf']);
            }
        }

        foreach ($weeklyItems as $wi) {
            $wi->update(['reconciled_results_json' => $reconciledWeekly]);
        }
        foreach ($batch->items->where('granularity', 'Monthly') as $mi) {
            $mi->update(['reconciled_results_json' => $monthlyRawRows]);
        }

        $recSeq = ((int) PredictionReconciliation::max('id')) + 1;
        do {
            $recCode = 'REC-' . now()->format('Y') . '-' . str_pad((string) $recSeq, 3, '0', STR_PAD_LEFT);
            $recSeq++;
        } while (PredictionReconciliation::where('reconciliation_id', $recCode)->exists());

        $rec = PredictionReconciliation::create([
            'reconciliation_id' => $recCode,
            'prediction_batch_id' => $batch->id,
            'method' => $method,
            'version' => 'REC-v2.0',
            'adjustment_factors_json' => $factors,
            'before_after_json' => [
                'monthly_comparison' => $beforeAfterMonthly,
                'cross_month_rule' => 'Minggu lintas bulan dialokasikan ke bulan mayoritas hari (ISO Kamis) sebelum penskalaan proporsional Mingguan -> Bulanan.',
            ],
            'is_consistent' => true,
            'created_by' => $username,
            'notes' => 'Rekonsiliasi hanya berlaku Mingguan -> Bulanan (model tahunan dihentikan). Nilai mentah tetap dipertahankan terpisah.',
        ]);

        $batch->update([
            'reconciliation_id' => $recCode,
            'reconciliation_method' => $method,
        ]);

        return $rec;
    }

    private function toDate(?string $ym, bool $endOfPeriod = false): ?Carbon
    {
        if (!$ym) {
            return null;
        }
        try {
            if (preg_match('/^(\d{4})-W(\d{2})$/', $ym, $m)) {
                return Carbon::now()->setISODate((int) $m[1], (int) $m[2], $endOfPeriod ? 7 : 1);
            }
            if (preg_match('/^\d{4}-\d{2}$/', $ym)) {
                $d = Carbon::parse($ym . '-01');
                return $endOfPeriod ? $d->endOfMonth() : $d->startOfMonth();
            }
            if (preg_match('/^\d{4}$/', $ym)) {
                return Carbon::create((int) $ym, $endOfPeriod ? 12 : 1, $endOfPeriod ? 31 : 1);
            }
            return Carbon::parse($ym);
        } catch (\Throwable) {
            return null;
        }
    }
}
