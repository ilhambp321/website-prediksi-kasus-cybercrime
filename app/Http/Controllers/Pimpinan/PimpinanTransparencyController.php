<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pimpinan\Concerns\HasPimpinanContext;
use App\Models\AnalystExperiment;
use App\Models\AnalystFeatureDataset;
use App\Models\AnalystPrediction;
use App\Models\DatasetSplit;
use App\Models\ReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PimpinanTransparencyController extends Controller
{
    use HasPimpinanContext;

    /**
     * FT-P-16: Ringkasan Pembagian Data Training dan Testing (Read-Only Eksekutif)
     */
    public function ringkasanSplit(Request $request)
    {
        $ctx = $this->pimpinanContext('ringkasan-split');

        // Pimpinan only views published/released publications (never DRAFT PRD-2026-02)
        $publishedList = AnalystPrediction::where('status', 'DIPUBLIKASI')->orderByDesc('id')->get();
        $selectedPubKode = (string) $request->query('publikasi', $publishedList->first()?->kode ?? 'PRD-2026-01');
        $selectedPub = $publishedList->firstWhere('kode', $selectedPubKode) ?? $publishedList->first();

        // Splits linked to published/tested production lineage (exclude draft/unreleased experiments)
        $releasedSplitIds = AnalystExperiment::whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
            ->pluck('split_id')
            ->filter()
            ->unique()
            ->values();

        $splits = DatasetSplit::with('datasetVersion')
            ->whereIn('split_id', $releasedSplitIds->isNotEmpty() ? $releasedSplitIds : ['SPL-2026-01', 'SPL-2025-07'])
            ->when($request->filled('granularitas') && $request->query('granularitas') !== 'Semua', fn ($q) => $q->where('granularitas', $request->query('granularitas')))
            ->when($request->filled('target') && $request->query('target') !== 'Semua', fn ($q) => $q->where('target', 'like', '%' . $request->query('target') . '%'))
            ->orderByDesc('split_id')
            ->get();

        $defaultSplit = $splits->firstWhere('split_id', 'SPL-2026-01') ?? $splits->first();
        $selectedSplitId = (string) $request->query('split_id', $defaultSplit?->split_id ?? 'SPL-2026-01');
        $selectedSplit = $splits->firstWhere('split_id', $selectedSplitId) ?? $defaultSplit;

        $featureDataset = $selectedSplit
            ? AnalystFeatureDataset::where('feature_id', $selectedSplit->feature_dataset_id)->first()
            : $ctx['activeFeatureDataset'];

        $linkedExperiments = $selectedSplit
            ? AnalystExperiment::where('split_id', $selectedSplit->split_id)
                ->whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
                ->orderByDesc('id')
                ->get()
            : collect();

        $rawObs = ($selectedSplit?->n_total ?? 24) + ($selectedSplit?->n_context_lag ?? 12);

        return view('pimpinan.pages.ringkasan-split', array_merge($ctx, compact(
            'publishedList',
            'selectedPub',
            'splits',
            'selectedSplit',
            'featureDataset',
            'linkedExperiments',
            'rawObs'
        )));
    }

    /**
     * FT-P-16 Export: Unduh Ringkasan Metodologi PDF (Tanpa Baris Data TRAIN/TEST)
     */
    public function exportMetodologiPdf(Request $request)
    {
        $ctx = $this->pimpinanContext('ringkasan-split');
        $splitId = (string) $request->query('split_id', $ctx['activeSplit']?->split_id ?? 'SPL-2026-01');
        $split = DatasetSplit::with('datasetVersion')->where('split_id', $splitId)->first() ?? $ctx['activeSplit'];
        $featureDataset = $split
            ? AnalystFeatureDataset::where('feature_id', $split->feature_dataset_id)->first()
            : $ctx['activeFeatureDataset'];

        $experiments = AnalystExperiment::where('split_id', $split?->split_id ?? 'SPL-2026-01')
            ->whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
            ->orderByDesc('id')
            ->get();

        $username = $request->user()->username ?? 'teguh.pimpinan';
        ReportExport::create([
            'kode' => 'UND-' . str_pad((string) (ReportExport::count() + 10), 2, '0', STR_PAD_LEFT),
            'siapa' => $username,
            'apa' => "Ringkasan Metodologi Split ({$split?->split_id})",
            'format' => 'PDF',
            'kapan' => now(),
        ]);

        $this->logAudit('Unduh Ringkasan Metodologi Split PDF (FT-P-16)', $split?->split_id ?? 'SPL-2026-01');

        $pdf = Pdf::loadView('pimpinan.exports.methodology-pdf', [
            'dataset' => $ctx['activeDataset'],
            'split' => $split,
            'featureDataset' => $featureDataset,
            'experiments' => $experiments,
            'publishedPrediction' => $ctx['publishedPrediction'],
        ]);

        return $pdf->download('ringkasan_metodologi_split_' . strtolower($split?->split_id ?? 'spl') . '.pdf');
    }

    /**
     * FT-P-17: Hasil Pengujian dan Metrik Model pada Data Testing (Read-Only)
     */
    public function hasilPengujian(Request $request)
    {
        $ctx = $this->pimpinanContext('hasil-pengujian');

        $experiments = AnalystExperiment::with('datasetSplit')
            ->whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
            ->orderByDesc('id')
            ->get();

        $allBatchItems = $ctx['publishedBatch']?->items
            ->filter(fn ($i) => in_array($i->config_code, ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY', 'LR_WOM', 'RF_WOM'], true))
            ->values() ?? collect();

        $splitIds = $experiments->pluck('split_id')->filter()->unique()->sortDesc()->values();
        $defaultTestSplit = $splitIds->contains('SPL-2026-01') ? 'SPL-2026-01' : ($splitIds->first() ?? 'SPL-2026-01');
        $selectedSplitId = (string) $request->query('split_id', $defaultTestSplit);
        $selectedSplit = DatasetSplit::where('split_id', $selectedSplitId)->first() ?? $ctx['activeSplit'];

        $scoped = $experiments->where('split_id', $selectedSplitId)->values();
        if ($scoped->isEmpty()) {
            $scoped = $experiments;
        }

        $rfExp = $scoped->first(fn ($e) => str_contains(strtolower($e->algoritma), 'random forest'));
        $lrExp = $scoped->first(fn ($e) => str_contains(strtolower($e->algoritma), 'linear'));

        // Build side-by-side out-of-sample TEST chart & summary table (no individual case rows)
        $rfRows = collect($rfExp?->test_predictions_json ?? [])->keyBy('periode');
        $lrRows = collect($lrExp?->test_predictions_json ?? [])->keyBy('periode');
        $periods = $rfRows->keys()->merge($lrRows->keys())->unique()->sort()->values();

        $testSeries = $periods->map(function ($ym) use ($rfRows, $lrRows) {
            $rf = $rfRows->get($ym);
            $lr = $lrRows->get($ym);
            $aktual = $rf['aktual'] ?? $lr['aktual'] ?? null;

            return [
                'periode' => $ym,
                'aktual' => $aktual,
                'rf_pred' => $rf['pred_clipped'] ?? null,
                'rf_err' => $rf['error'] ?? null,
                'rf_smape' => $rf['smape_row'] ?? null,
                'lr_pred' => $lr['pred_clipped'] ?? null,
                'lr_err' => $lr['error'] ?? null,
                'lr_smape' => $lr['smape_row'] ?? null,
            ];
        })->values();

        $sameTestSplit = $rfExp && $lrExp && $rfExp->split_id === $lrExp->split_id;
        $hasValidTestForSplit = ($rfExp && $rfExp->test_smape !== null) || ($lrExp && $lrExp->test_smape !== null);
        $zeroActualPeriods = $testSeries->filter(fn ($r) => (int) ($r['aktual'] ?? 1) === 0)->pluck('periode')->values();
        $highErrorPeriods = $testSeries->filter(fn ($r) => (float) ($r['rf_smape'] ?? 0) > 10 || (float) ($r['lr_smape'] ?? 0) > 10)->pluck('periode')->values();

        return view('pimpinan.pages.hasil-pengujian', array_merge($ctx, compact(
            'splitIds',
            'selectedSplitId',
            'selectedSplit',
            'experiments',
            'allBatchItems',
            'rfExp',
            'lrExp',
            'testSeries',
            'sameTestSplit',
            'hasValidTestForSplit',
            'zeroActualPeriods',
            'highErrorPeriods'
        )));
    }

    /**
     * FT-P-18: Riwayat dan Perbandingan Kinerja Model Antarversi (Read-Only)
     */
    public function riwayatKinerja(Request $request)
    {
        $ctx = $this->pimpinanContext('riwayat-kinerja');

        $versions = AnalystExperiment::with('datasetSplit')
            ->whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
            ->orderByRaw("FIELD(status, 'ACTIVE', 'TESTED', 'RETIRED'), experiment_id DESC")
            ->get();

        $expAId = (string) $request->query('exp_a', $versions->first()?->experiment_id ?? 'EXP-2026-01');
        $expBId = (string) $request->query('exp_b', $versions->skip(1)->first()?->experiment_id ?? ($versions->first()?->experiment_id ?? 'EXP-2026-02'));

        $expA = $versions->firstWhere('experiment_id', $expAId) ?? $versions->first();
        $expB = $versions->firstWhere('experiment_id', $expBId) ?? $versions->skip(1)->first() ?? $expA;

        // Equivalence check per FT-P-18 rules: same target, granularity, and TEST split range
        $comparable = $expA && $expB
            && $expA->split_id === $expB->split_id
            && $expA->target === $expB->target
            && ($expA->datasetSplit?->granularitas === $expB->datasetSplit?->granularitas);

        // Trend payload in chronological order (oldest -> newest)
        $trendPayload = $versions->reverse()->values()->map(fn ($v) => [
            'kode' => $v->experiment_id . ' (' . (str_contains($v->algoritma, 'Random') ? 'RF' : 'LR') . ')',
            'versi' => $v->versi,
            'split_id' => $v->split_id,
            'test_mae' => $v->test_mae !== null ? (float) $v->test_mae : null,
            'test_rmse' => $v->test_rmse !== null ? (float) $v->test_rmse : null,
            'test_smape' => $v->test_smape !== null ? (float) $v->test_smape : null,
            'train_smape' => $v->train_smape !== null ? (float) $v->train_smape : null,
        ]);

        // Also show official publications (DIPUBLIKASI & DITARIK — NEVER DRAFT)
        $publications = AnalystPrediction::whereIn('status', ['DIPUBLIKASI', 'DITARIK'])
            ->orderByDesc('id')
            ->get();

        $allBatchItems = $ctx['publishedBatch']?->items
            ->filter(fn ($i) => in_array($i->config_code, ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY', 'LR_WOM', 'RF_WOM'], true))
            ->values() ?? collect();

        return view('pimpinan.pages.riwayat-kinerja', array_merge($ctx, compact(
            'versions',
            'expA',
            'expB',
            'comparable',
            'trendPayload',
            'publications',
            'allBatchItems'
        )));
    }

    /**
     * FT-P-18 Export: Unduh Ringkasan Riwayat & Perbandingan Kinerja Model (CSV Agregat)
     */
    public function exportRiwayatKinerja(Request $request)
    {
        $versions = AnalystExperiment::with('datasetSplit')
            ->whereIn('status', ['ACTIVE', 'TESTED', 'RETIRED'])
            ->orderByRaw("FIELD(status, 'ACTIVE', 'TESTED', 'RETIRED'), experiment_id DESC")
            ->get();

        $this->logAudit('Unduh Ringkasan Perbandingan Kinerja Model (FT-P-18)', 'Riwayat Eksperimen Terpublikasi');

        return response()->streamDownload(function () use ($versions) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID_Eksperimen',
                'Split_ID',
                'Rasio_Split',
                'Rentang_TEST',
                'Algoritma',
                'Versi',
                'Target',
                'Status',
                'TRAIN_sMAPE_%',
                'TEST_MAE',
                'TEST_RMSE',
                'TEST_sMAPE_%',
                'TEST_R2',
                'Gap_sMAPE',
                'Indikasi_Overfitting',
                'Tanggal_Evaluasi',
                'Alasan_Perubahan',
            ]);

            foreach ($versions as $v) {
                $sp = $v->datasetSplit;
                $testRange = $sp ? ($sp->test_start?->format('Y-m-d') . ' s.d. ' . $sp->test_end?->format('Y-m-d')) : '-';
                fputcsv($out, [
                    $v->experiment_id,
                    $v->split_id,
                    $sp?->split_ratio ?? '70:30',
                    $testRange,
                    $v->algoritma,
                    $v->versi,
                    $v->target,
                    $v->status,
                    $v->train_smape,
                    $v->test_mae,
                    $v->test_rmse,
                    $v->test_smape,
                    $v->test_r2 ?? 'N/A',
                    $v->gap_smape,
                    $v->overfitting_level,
                    $v->waktu_eksperimen,
                    $v->alasan_rekomendasi,
                ]);
            }
            fclose($out);
        }, 'ringkasan_riwayat_kinerja_model.csv');
    }
}
