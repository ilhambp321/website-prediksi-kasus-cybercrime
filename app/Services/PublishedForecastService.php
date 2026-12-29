<?php

namespace App\Services;

use App\Models\AnalystPrediction;
use App\Models\PredictionBatch;
use App\Models\PredictionBatchItem;
use Illuminate\Support\Collection;

class PublishedForecastService
{
    public const INDO_MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const INDO_MONTH_SHORT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public const MONTHLY_ELAPSED_NOTE = 'Catatan: per 23/24 Desember 2026, periode Januari–Desember 2026 telah berjalan hingga akhir tahun (horizon uji ketat 1–12 minggu / 1–6 bulan; bulan 7–12 berstatus Proyeksi Indikatif).';

    /**
     * Aturan kelayakan publikasi per konfigurasi:
     * Lolos Baseline Naive AND sMAPE TEST <= 20%.
     */
    public static function evaluateConfigurationGate(?bool $lolosBaseline, ?float $smapeTest): array
    {
        $alasan = [];
        if ($lolosBaseline !== true) {
            $alasan[] = 'Kalah dari Baseline Naive';
        }
        if ($smapeTest === null || $smapeTest > 20.0) {
            $alasan[] = 'sMAPE TEST kosong atau di atas 20%';
        }

        return [
            'lolos_baseline_naive' => $lolosBaseline === true,
            'smape_test' => $smapeTest,
            'boleh_publikasi' => empty($alasan),
            'alasan_penolakan' => $alasan,
        ];
    }

    /**
     * Sinkronkan atribut gerbang kelayakan dari eval_metrics_json pada item batch.
     */
    public static function syncItemEligibility(PredictionBatchItem $item): array
    {
        $m = $item->eval_metrics_json ?? [];
        $beats = isset($m['beats_baseline'])
            ? (bool) $m['beats_baseline']
            : ($item->lolos_baseline_naive !== null ? (bool) $item->lolos_baseline_naive : false);
        $smape = isset($m['test_smape']) && is_numeric($m['test_smape'])
            ? (float) $m['test_smape']
            : ($item->smape_test !== null ? (float) $item->smape_test : null);

        $gate = self::evaluateConfigurationGate($beats, $smape);
        $item->update($gate);

        return $gate;
    }

    public function latestPublishedBatch(): ?PredictionBatch
    {
        return PredictionBatch::with('items')
            ->where('publication_status', 'Published')
            ->orderByDesc('id')
            ->first();
    }

    public function latestPublishedPrediction(): ?AnalystPrediction
    {
        return AnalystPrediction::where('status', 'DIPUBLIKASI')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Ambil hanya konfigurasi yang boleh_publikasi = true dari batch Published.
     */
    public function eligiblePublishedItems(?PredictionBatch $batch = null): Collection
    {
        $batch = $batch ?? $this->latestPublishedBatch();
        if (!$batch || $batch->publication_status !== 'Published') {
            return collect();
        }

        return $batch->items
            ->filter(fn ($it) => (bool) $it->boleh_publikasi)
            ->values();
    }

    /**
     * Ambil horizon mingguan terpublikasi HANYA untuk konfigurasi yang boleh_publikasi = true.
     * Secara default untuk Pimpinan ($terujiOnly = true), membatasi pada 12 minggu pertama (Prediksi Teruji).
     */
    public function getPublishedWeeklyHorizon(?PredictionBatch $batch = null, float $factor = 1.0, bool $terujiOnly = true): array
    {
        $batch = $batch ?? $this->latestPublishedBatch();
        if (!$batch || $batch->publication_status !== 'Published') {
            return [];
        }

        $eligible = $this->eligiblePublishedItems($batch)
            ->where('granularity', 'Weekly')
            ->values();
        if ($eligible->isEmpty()) {
            return [];
        }

        $hasLr = $eligible->contains('config_code', 'LR_WEEKLY');
        $hasRf = $eligible->contains('config_code', 'RF_WEEKLY');
        $sourceItem = $eligible->firstWhere('config_code', 'LR_WEEKLY') ?? $eligible->first();
        $rows = $sourceItem?->reconciled_results_json ?: ($sourceItem?->forecast_results_json ?? []);
        $rowsArr = is_array($rows) ? $rows : [];
        if ($terujiOnly) {
            $rowsArr = array_slice($rowsArr, 0, min(12, count($rowsArr)));
        }

        return array_map(function ($r) use ($factor, $hasLr, $hasRf) {
            $lr = $hasLr ? (int) round(($r['lr'] ?? 0) * $factor) : null;
            $rf = $hasRf ? (int) round(($r['rf'] ?? 0) * $factor) : null;
            $bawah = isset($r['bawah']) && $r['bawah'] !== null ? (int) round($r['bawah'] * $factor) : null;
            $atas = isset($r['atas']) && $r['atas'] !== null ? (int) round($r['atas'] * $factor) : null;

            return array_merge($r, [
                'lr' => $lr,
                'rf' => $rf,
                'bawah' => $bawah,
                'atas' => $atas,
                'selisih' => ($lr !== null && $rf !== null) ? abs($lr - $rf) : null,
            ]);
        }, $rowsArr);
    }

    /**
     * Ambil hanya horizon bulanan yang lolos uji & boleh_publikasi = true (3–6 bulan).
     * Mengembalikan [] bila tidak ada model bulanan yang lolos gerbang kelayakan.
     */
    public function getPublishedMonthlyHorizon(
        ?PredictionBatch $batch = null,
        ?AnalystPrediction $prediction = null,
        float $factor = 1.0
    ): array {
        $batch = $batch ?? $this->latestPublishedBatch();
        $prediction = $prediction ?? $this->latestPublishedPrediction();

        if ($batch && $batch->publication_status === 'Published') {
            $eligibleMonthly = $batch->items
                ->where('granularity', 'Monthly')
                ->filter(fn ($it) => (bool) $it->boleh_publikasi)
                ->values();

            if ($eligibleMonthly->isEmpty()) {
                return [];
            }

            $hasLr = $eligibleMonthly->contains('config_code', 'LR_MONTHLY');
            $hasRf = $eligibleMonthly->contains('config_code', 'RF_MONTHLY');
            $src = $eligibleMonthly->firstWhere('config_code', 'LR_MONTHLY') ?? $eligibleMonthly->first();
            $raw = $src?->forecast_results_json ?? [];
            $rows = array_values(array_slice(is_array($raw) ? $raw : [], 0, 6));

            return $this->applyDimensionFactor($rows, $factor, $hasLr, $hasRf);
        }

        // Fallback non-batch hanya jika bukan mingguan dan punya metrik valid
        if ($prediction && $prediction->status === 'DIPUBLIKASI' && empty($prediction->alasan_penolakan) && str_contains((string) $prediction->granularitas, 'Bulanan') && !str_contains((string) $prediction->config_code, 'WEEKLY')) {
            $predRows = is_array($prediction->rows_json) ? array_values($prediction->rows_json) : [];
            if (count($predRows) > 0) {
                $rows = array_values(array_slice($predRows, 0, min(6, count($predRows))));
                return $this->applyDimensionFactor($rows, $factor, true, true);
            }
        }

        return [];
    }

    /**
     * Satu fungsi ringkasan bulanan bersama untuk Analis, Pimpinan, dan Ekspor.
     *
     * @param  PredictionBatch|int|null  $batch
     * @param  string  $model  'LR' atau 'RF'
     * @param  string  $valueType  'mentah' atau 'terkonsiliasi'
     */
    public function summarizeMonthlyForecast(
        PredictionBatch|int|null $batch = null,
        string $model = 'LR',
        string $valueType = 'mentah',
        float $factor = 1.0
    ): array {
        if (is_int($batch)) {
            $batch = PredictionBatch::with('items')->find($batch);
        } else {
            $batch = $batch ?? $this->latestPublishedBatch();
        }

        $modelKey = strtoupper(trim($model)) === 'RF' ? 'rf' : 'lr';
        $typeNormalized = strtolower(trim($valueType)) === 'terkonsiliasi' ? 'terkonsiliasi' : 'mentah';

        if (!$batch) {
            return [
                'batch_id' => null,
                'model' => strtoupper($modelKey),
                'value_type' => $typeNormalized,
                'rows' => collect(),
                'count' => 0,
                'total' => 0,
                'average' => 0.0,
                'highest' => null,
                'lowest' => null,
                'period_elapsed_note' => self::MONTHLY_ELAPSED_NOTE,
            ];
        }

        $configCode = $modelKey === 'lr' ? 'LR_MONTHLY' : 'RF_MONTHLY';
        $item = $batch->items->firstWhere('config_code', $configCode)
            ?? $batch->items->where('granularity', 'Monthly')->first();

        $rawRows = ($typeNormalized === 'terkonsiliasi' && !empty($item?->reconciled_results_json))
            ? $item->reconciled_results_json
            : ($item?->forecast_results_json ?? []);

        $rows = collect(is_array($rawRows) ? $rawRows : [])->map(function ($r) use ($factor, $modelKey) {
            $lr = (int) round(($r['lr'] ?? 0) * $factor);
            $rf = (int) round(($r['rf'] ?? 0) * $factor);
            $val = $modelKey === 'lr' ? $lr : $rf;

            return array_merge($r, [
                'lr' => $lr,
                'rf' => $rf,
                'nilai_model' => $val,
                'selisih' => abs($lr - $rf),
            ]);
        })->values();

        $count = $rows->count();
        $total = (int) $rows->sum('nilai_model');
        $average = $count > 0 ? round($total / $count, 1) : 0.0;

        // Urutkan tertinggi & terendah STRICT pada kolom model yang sama ('lr' untuk LR, 'rf' untuk RF)
        $highest = $rows->sortByDesc('nilai_model')->first();
        $lowest = $rows->sortBy('nilai_model')->first();

        return [
            'batch_id' => $batch->batch_id,
            'model' => strtoupper($modelKey),
            'value_type' => $typeNormalized,
            'rows' => $rows,
            'count' => $count,
            'total' => $total,
            'average' => $average,
            'highest' => $highest,
            'lowest' => $lowest,
            'period_elapsed_note' => self::MONTHLY_ELAPSED_NOTE,
        ];
    }

    /**
     * Backward-compatible wrapper returning published monthly horizon (3-6 months).
     */
    public function buildMonthlyComparisonForYear(
        int $targetYear = 2026,
        ?PredictionBatch $batch = null,
        ?AnalystPrediction $prediction = null,
        float $factor = 1.0
    ): array {
        return $this->getPublishedMonthlyHorizon($batch, $prediction, $factor);
    }

    /**
     * Skenario Proyeksi 2026–2035 (Tren Berlanjut, Melambat, Stagnan).
     * Bukan prediksi teruji ML, tanpa interval kepercayaan.
     */
    public function buildProjectionScenarios(?PredictionBatch $batch = null, ?int $datasetId = null): array
    {
        $batch = $batch ?? $this->latestPublishedBatch();
        if (!empty($batch?->projection_scenarios_json['ok'])) {
            return $batch->projection_scenarios_json;
        }

        $ml = app(CybercrimeMlService::class);
        $series = $ml->buildTimeSeries($datasetId ?? $batch?->dataset_version_id, 'Tahunan', 'case_count');
        if (empty($series)) {
            $series = [
                ['ym' => '2023', 'target' => 17159],
                ['ym' => '2024', 'target' => 19984],
                ['ym' => '2025', 'target' => 23440],
            ];
        }
        $res = $ml->runProjectionScenarios($series, 2026, 2035);
        return !empty($res['ok']) ? $res : ['ok' => false, 'historical' => [], 'rows' => []];
    }

    private function applyDimensionFactor(array $rows, float $factor, bool $allowLr = true, bool $allowRf = true): array
    {
        return array_map(function ($r) use ($factor, $allowLr, $allowRf) {
            $lr = $allowLr ? (int) round(($r['lr'] ?? 0) * $factor) : null;
            $rf = $allowRf ? (int) round(($r['rf'] ?? 0) * $factor) : null;
            $bawah = isset($r['bawah']) && $r['bawah'] !== null ? (int) round($r['bawah'] * $factor) : 0;
            $atas = isset($r['atas']) && $r['atas'] !== null ? (int) round($r['atas'] * $factor) : 0;
            return array_merge($r, [
                'lr' => $lr,
                'rf' => $rf,
                'bawah' => $bawah,
                'atas' => $atas,
                'selisih' => ($lr !== null && $rf !== null) ? abs($lr - $rf) : null,
            ]);
        }, $rows);
    }

    /**
     * Daftar opsi Model/Skenario untuk dropdown halaman M1-M4 (Pimpinan hanya melihat yang boleh_publikasi).
     */
    public function availableWomSources(?PredictionBatch $batch = null, bool $pimpinanScope = true): array
    {
        $batch = $batch ?? $this->latestPublishedBatch();
        $sources = [
            'Tren Berlanjut' => 'Skenario: Tren Berlanjut (Bukan Prediksi Teruji)',
            'Melambat' => 'Skenario: Melambat (Bukan Prediksi Teruji)',
            'Stagnan' => 'Skenario: Stagnan (Bukan Prediksi Teruji)',
        ];

        $womItems = $batch?->items->whereIn('config_code', ['LR_WOM', 'RF_WOM']) ?? collect();
        foreach (['LR_WOM' => 'Model: Linear Regression WOM (M1–M4)', 'RF_WOM' => 'Model: Random Forest Diff WOM (M1–M4)'] as $code => $label) {
            $it = $womItems->firstWhere('config_code', $code);
            $allowed = $it && (bool) $it->boleh_publikasi && (!$pimpinanScope || $batch?->publication_status === 'Published');
            if (!$pimpinanScope || $allowed) {
                $sources[$code] = $label . ($allowed ? ' [Lolos Gerbang]' : ' [Diblokir • DRAFT]');
            }
        }

        return $sources;
    }

    /**
     * Ambil grid 12 bulan × (M1, M2, M3, M4, Total) beserta Total Tahunan dan Tingkat Keandalan.
     * Menjamin zero angka model diblokir bila $pimpinanScope = true.
     */
    public function getWomGrid(
        ?PredictionBatch $batch = null,
        string $sourceKey = 'Tren Berlanjut',
        int $tahun = 2027,
        ?int $bulan = null,
        bool $pimpinanScope = true
    ): array {
        $batch = $batch ?? $this->latestPublishedBatch();
        if (!$batch || !\Illuminate\Support\Facades\Schema::hasTable('prediction_wom_forecasts')) {
            return ['ok' => false, 'blocked' => false, 'months' => collect(), 'annual_total' => 0, 'total_days' => 365];
        }

        $isScenario = in_array($sourceKey, ['Tren Berlanjut', 'Melambat', 'Stagnan'], true);
        if (!$isScenario && $pimpinanScope) {
            if ($batch->publication_status !== 'Published') {
                return ['ok' => false, 'blocked' => true, 'reason' => 'Batch belum DIPUBLIKASI.', 'months' => collect(), 'annual_total' => 0, 'total_days' => 365];
            }
            $item = $batch->items->firstWhere('config_code', $sourceKey);
            if (!$item || !$item->boleh_publikasi) {
                return ['ok' => false, 'blocked' => true, 'reason' => 'Model diblokir gerbang kelayakan.', 'months' => collect(), 'annual_total' => 0, 'total_days' => 365];
            }
        }

        $query = \App\Models\PredictionWomForecast::where('batch_id', $batch->batch_id)
            ->where('tahun', $tahun);
        if ($isScenario) {
            $query->where('config_code', 'SCENARIO')->where('skenario', $sourceKey);
        } else {
            $query->where('config_code', $sourceKey)->where('skenario', 'NONE');
        }
        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $query->where('bulan', $bulan);
        }

        $rows = $query->orderBy('bulan')->orderBy('minggu_ke')->get();

        // Pada Pimpinan untuk model ML, pastikan baris M1-M4 melampaui 12 minggu hanya tampil dengan filter/blokir jika tidak teruji
        if (!$isScenario && $pimpinanScope) {
            $rows = $rows->filter(fn ($r) => $r->tingkat_keandalan === 'Prediksi Teruji' || $r->boleh_publikasi)->values();
        }

        $grouped = $rows->groupBy('bulan')->map(function ($mRows, $moNum) {
            $byMg = $mRows->keyBy('minggu_ke');
            $m1 = $byMg->get(1)?->kasus ?? 0;
            $m2 = $byMg->get(2)?->kasus ?? 0;
            $m3 = $byMg->get(3)?->kasus ?? 0;
            $m4 = $byMg->get(4)?->kasus ?? 0;
            $days = $mRows->sum('jumlah_hari');
            $tiers = $mRows->pluck('tingkat_keandalan')->unique()->implode(' / ');
            $bawahSum = $mRows->whereNotNull('batas_bawah')->isNotEmpty() ? $mRows->sum('batas_bawah') : null;
            $atasSum = $mRows->whereNotNull('batas_atas')->isNotEmpty() ? $mRows->sum('batas_atas') : null;

            return [
                'bulan_num' => (int) $moNum,
                'bulan_nama' => self::INDO_MONTHS[(int) $moNum] ?? (string) $moNum,
                'm1' => (int) $m1,
                'm2' => (int) $m2,
                'm3' => (int) $m3,
                'm4' => (int) $m4,
                'm4_days' => (int) ($byMg->get(4)?->jumlah_hari ?? 7),
                'jumlah_hari' => (int) $days,
                'total' => (int) ($m1 + $m2 + $m3 + $m4),
                'batas_bawah' => $bawahSum,
                'batas_atas' => $atasSum,
                'tingkat_keandalan' => $tiers ?: 'Simulasi Skenario',
            ];
        })->sortBy('bulan_num')->values();

        return [
            'ok' => true,
            'blocked' => false,
            'tahun' => $tahun,
            'source' => $sourceKey,
            'months' => $grouped,
            'annual_total' => (int) $grouped->sum('total'),
            'total_days' => (int) $grouped->sum('jumlah_hari'),
        ];
    }
}
