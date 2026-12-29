<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pimpinan\Concerns\HasPimpinanContext;
use App\Models\PredictionBatch;
use App\Services\GroupedPipelineService;
use App\Services\WorkbookExportService;
use Illuminate\Http\Request;

class PimpinanBatchViewController extends Controller
{
    use HasPimpinanContext;

    private function resolveParams(Request $request, GroupedPipelineService $pipeline): array
    {
        $splitOptions = GroupedPipelineService::DATASET_SPLIT_OPTIONS;
        $rawSelection = (string) $request->query('dataset', 'V1_train');
        if (!isset($splitOptions[$rawSelection])) {
            $rawSelection = 'V1_train';
        }
        $opt = $splitOptions[$rawSelection];
        $datasetSelection = $rawSelection;
        $datasetCode = $opt['dataset'];
        $splitType = $opt['split'];
        $datasetSplitLabel = $opt['label'];

        $tahun = (int) $request->query('tahun', 2026);
        if ($tahun < 2026 || $tahun > 2035) {
            $tahun = 2026;
        }
        $target = $request->query('target', 'Total_Kasus') === 'Jumlah_Kerugian_Rp' ? 'Jumlah_Kerugian_Rp' : 'Total_Kasus';
        $bulan = $request->query('bulan', 'Semua');

        $filters = [
            'wilayah' => (string) $request->query('wilayah', 'Semua'),
            'platform' => (string) $request->query('platform', 'Semua'),
            'jenis_kejahatan' => (string) $request->query('jenis_kejahatan', 'Semua'),
            'jenis_kelamin_korban' => (string) $request->query('jenis_kelamin_korban', 'Semua'),
        ];
        $filterOptions = $pipeline->getFilterOptions($datasetCode);
        $publishedBatch = $pipeline->getLatestBatch('Published') ?? $pipeline->getLatestBatch();

        return compact(
            'datasetSelection',
            'datasetCode',
            'splitType',
            'datasetSplitLabel',
            'splitOptions',
            'tahun',
            'target',
            'bulan',
            'filters',
            'filterOptions',
            'publishedBatch'
        );
    }

    private function buildVisualAnalyticsContext(GroupedPipelineService $pipeline, array $p): array
    {
        $histFilters = array_merge($p['filters'], [
            'split_type' => $p['splitType'] === 'all' ? null : $p['splitType'],
        ]);
        $histStats = $pipeline->getHistoricalStats($p['datasetCode'], $histFilters);
        $mapDatasetCode = in_array('Wilayah', GroupedPipelineService::DATASETS[$p['datasetCode']]['dims'], true)
            ? $p['datasetCode']
            : 'V1';
        $mapPoints = !empty($histStats['map_points'])
            ? $histStats['map_points']
            : ($pipeline->getHistoricalStats($mapDatasetCode, [
                'split_type' => $p['splitType'] === 'all' ? null : $p['splitType'],
            ])['map_points'] ?? []);
        $selectedProvince = $p['filters']['wilayah'] !== 'Semua'
            ? $p['filters']['wilayah']
            : ($mapPoints[0]['wilayah'] ?? 'DKI Jakarta');

        return compact('histStats', 'mapDatasetCode', 'mapPoints', 'selectedProvince');
    }

    public function prediksiMingguan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->pimpinanContext('prediksi-mingguan');
        $p = $this->resolveParams($request, $pipeline);
        $fc = $pipeline->getForecastData(
            $p['datasetCode'],
            $p['filters'],
            $p['publishedBatch']?->batch_id,
            $p['tahun'],
            $p['tahun'],
            false,
            $p['splitType']
        );

        $rows = collect($fc['weekly'] ?? [])
            ->when($p['bulan'] !== 'Semua' && is_numeric($p['bulan']), fn ($c) => $c->where('bulan', (int) $p['bulan']))
            ->values();

        $monthlyRows = collect($fc['monthly'] ?? [])->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $p);

        return view('pimpinan.pages.prediksi-mingguan', array_merge($ctx, $p, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'indoMonths' => GroupedPipelineService::INDO_MONTHS,
            'rows' => $rows,
            'monthlyRows' => $monthlyRows,
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function prediksiBulanan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->pimpinanContext('prediksi-bulanan');
        $p = $this->resolveParams($request, $pipeline);
        $fc = $pipeline->getForecastData(
            $p['datasetCode'],
            $p['filters'],
            $p['publishedBatch']?->batch_id,
            $p['tahun'],
            $p['tahun'],
            false,
            $p['splitType']
        );
        $rows = collect($fc['monthly'] ?? [])->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $p);

        return view('pimpinan.pages.prediksi-bulanan', array_merge($ctx, $p, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'rows' => $rows,
            'monthlyRows' => $rows,
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function prediksiTahunan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->pimpinanContext('prediksi-tahunan');
        $p = $this->resolveParams($request, $pipeline);
        $endYear = (int) $request->query('end_year', 2035);
        if (!in_array($endYear, [2030, 2035], true)) {
            $endYear = 2035;
        }
        $fc = $pipeline->getForecastData(
            $p['datasetCode'],
            $p['filters'],
            $p['publishedBatch']?->batch_id,
            2026,
            $endYear,
            false,
            $p['splitType']
        );
        $rows = collect($fc['yearly'] ?? [])->values();
        $monthlyRows = collect($fc['monthly'] ?? [])->where('tahun', 2026)->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $p);

        return view('pimpinan.pages.prediksi-tahunan', array_merge($ctx, $p, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'endYear' => $endYear,
            'rows' => $rows,
            'monthlyRows' => $monthlyRows,
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function exportForecastCsv(Request $request, GroupedPipelineService $pipeline)
    {
        $scope = $request->query('scope', 'mingguan');
        $p = $this->resolveParams($request, $pipeline);
        $start = $scope === 'tahunan' ? 2026 : $p['tahun'];
        $end = $scope === 'tahunan' ? 2035 : $p['tahun'];
        $fc = $pipeline->getForecastData(
            $p['datasetCode'],
            $p['filters'],
            $p['publishedBatch']?->batch_id,
            $start,
            $end,
            false,
            $p['splitType']
        );

        $this->logAudit("Ekspor CSV {$scope} Pimpinan", "{$p['datasetSelection']} ({$start}-{$end})");

        return response()->streamDownload(function () use ($scope, $fc) {
            $out = fopen('php://output', 'w');
            if ($scope === 'mingguan') {
                fputcsv($out, ['Tahun', 'Bulan', 'Minggu_Ke', 'Hari', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Status']);
                foreach ($fc['weekly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['bulan_nama'], 'Minggu ' . $r['minggu_ke'], $r['jumlah_hari'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            } elseif ($scope === 'bulanan') {
                fputcsv($out, ['Tahun', 'Bulan', 'Jumlah_Minggu', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Status']);
                foreach ($fc['monthly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['bulan_nama'], $r['jumlah_minggu'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            } else {
                fputcsv($out, ['Tahun', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Status']);
                foreach ($fc['yearly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            }
            fclose($out);
        }, "pimpinan_proyeksi_{$scope}_{$p['datasetSelection']}.csv");
    }

    public function exportExcel(PredictionBatch $batch, WorkbookExportService $exporter)
    {
        $this->logAudit('Unduh Excel Eksekutif Pimpinan', $batch->batch_id);
        return $exporter->downloadGroupedBatchExcel($batch, "laporan_eksekutif_{$batch->batch_id}.xlsx", true);
    }
}
