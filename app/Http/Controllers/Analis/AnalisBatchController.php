<?php

namespace App\Http\Controllers\Analis;

use App\Http\Controllers\Analis\Concerns\HasAnalisContext;
use App\Http\Controllers\Controller;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use App\Services\GroupedPipelineService;
use App\Services\WorkbookExportService;
use Illuminate\Http\Request;

class AnalisBatchController extends Controller
{
    use HasAnalisContext;

    public function jalankanPrediksi(Request $request)
    {
        $ctx = $this->analisContext('jalankan-prediksi');
        $batches = PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id')->get();
        $selectedBatchId = $request->query('batch', $batches->first()?->batch_id);
        $selectedBatch = $batches->firstWhere('batch_id', $selectedBatchId) ?? $batches->first();

        $allVersions = DatasetVersion::whereIn('dataset_code', array_keys(GroupedPipelineService::DATASETS))
            ->orderByDesc('aktif')
            ->orderByDesc('id')
            ->get();

        $uploadedDatasetsByCode = [];
        $defaultVersionIds = [];
        foreach (GroupedPipelineService::DATASETS as $code => $spec) {
            $versions = $allVersions->where('dataset_code', $code)->values();
            $uploadedDatasetsByCode[$code] = $versions->map(function (DatasetVersion $dsv) use ($spec) {
                return [
                    'id' => $dsv->id,
                    'versi' => $dsv->versi,
                    'kode' => $dsv->kode,
                    'train_filename' => $dsv->train_filename ?: $spec['train_file'],
                    'test_filename' => $dsv->test_filename ?: $spec['test_file'],
                    'train_rows' => (int) ($dsv->train_rows ?? 0),
                    'test_rows' => (int) ($dsv->test_rows ?? 0),
                    'overlap_count' => (int) ($dsv->overlap_count ?? 0),
                    'pengunggah' => $dsv->pengunggah ?: '-',
                    'waktu_unggah' => $dsv->waktu_unggah
                        ? $dsv->waktu_unggah->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                        : '-',
                    'aktif' => (bool) $dsv->aktif,
                    'status' => $dsv->aktif ? 'AKTIF' : ($dsv->status ?: 'Arsip'),
                ];
            })->all();

            $preferred = $versions->firstWhere('aktif', true) ?? $versions->first();
            $defaultVersionIds[$code] = $preferred?->id;
        }

        return view('analis.pages.jalankan-prediksi', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'uploadedDatasetsByCode' => $uploadedDatasetsByCode,
            'defaultVersionIds' => $defaultVersionIds,
            'batches' => $batches,
            'selectedBatch' => $selectedBatch,
        ]));
    }

    public function runJalankanPrediksi(Request $request, GroupedPipelineService $pipeline)
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $data = $request->validate([
            'datasets' => ['required', 'array', 'min:1'],
            'datasets.*' => ['in:V1,V2,V3'],
            'dataset_versions' => ['nullable', 'array'],
            'dataset_versions.*' => ['nullable', 'integer', 'exists:dataset_versions,id'],
            'split_mode' => ['required', 'in:csv,chronological'],
            'end_year' => ['required', 'integer', 'min:2026', 'max:2035'],
        ]);

        $selectedVersionIds = [];
        foreach ($data['datasets'] as $dsCode) {
            $verId = $data['dataset_versions'][$dsCode] ?? null;
            if ($verId) {
                $valid = DatasetVersion::where('id', (int) $verId)
                    ->where('dataset_code', $dsCode)
                    ->exists();
                if (!$valid) {
                    return back()->withErrors([
                        'dataset_versions' => "Versi dataset yang dipilih tidak sesuai dengan kategori {$dsCode}.",
                    ])->withInput();
                }
                $selectedVersionIds[$dsCode] = (int) $verId;
            }
        }

        $publishNow = $request->boolean('publish_immediately', false);
        $res = $pipeline->trainAllModels(
            $data['datasets'],
            $data['split_mode'],
            2026,
            (int) $data['end_year'],
            $request->user()->username ?? 'rina.analis',
            $publishNow,
            $selectedVersionIds
        );

        if (empty($res['ok'])) {
            return back()->with('toast', ['type' => 'error', 'msg' => $res['error'] ?? 'Gagal menjalankan proyeksi.']);
        }

        return redirect()->route('analis.jalankan-prediksi', ['batch' => $res['batch_id']])
            ->with('toast', ['type' => 'success', 'msg' => "Batch {$res['batch_id']} selesai! Proyeksi 2026–{$data['end_year']} (Minggu 1–4) untuk Total_Kasus & Jumlah_Kerugian_Rp siap dilihat."]);
    }

    private function resolveFilterParams(Request $request, GroupedPipelineService $pipeline): array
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
        $batchId = $request->query('batch') ?: $pipeline->getLatestBatch()?->batch_id;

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
            'batchId'
        );
    }

    private function buildVisualAnalyticsContext(GroupedPipelineService $pipeline, array $params): array
    {
        $histFilters = array_merge($params['filters'], [
            'split_type' => $params['splitType'] === 'all' ? null : $params['splitType'],
        ]);
        $histStats = $pipeline->getHistoricalStats($params['datasetCode'], $histFilters);

        $mapDatasetCode = in_array('Wilayah', GroupedPipelineService::DATASETS[$params['datasetCode']]['dims'], true)
            ? $params['datasetCode']
            : 'V1';
        $mapPoints = !empty($histStats['map_points'])
            ? $histStats['map_points']
            : ($pipeline->getHistoricalStats($mapDatasetCode, [
                'split_type' => $params['splitType'] === 'all' ? null : $params['splitType'],
            ])['map_points'] ?? []);

        $selectedProvince = $params['filters']['wilayah'] !== 'Semua'
            ? $params['filters']['wilayah']
            : ($mapPoints[0]['wilayah'] ?? 'DKI Jakarta');

        return compact('histStats', 'mapDatasetCode', 'mapPoints', 'selectedProvince');
    }

    public function prediksiMingguan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('prediksi-mingguan');
        $params = $this->resolveFilterParams($request, $pipeline);
        $fc = $pipeline->getForecastData(
            $params['datasetCode'],
            $params['filters'],
            $params['batchId'],
            $params['tahun'],
            $params['tahun'],
            false,
            $params['splitType']
        );

        $rows = collect($fc['weekly'] ?? [])
            ->when($params['bulan'] !== 'Semua' && is_numeric($params['bulan']), fn ($c) => $c->where('bulan', (int) $params['bulan']))
            ->values();

        $monthlyRows = collect($fc['monthly'] ?? [])->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $params);

        return view('analis.pages.prediksi-mingguan', array_merge($ctx, $params, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'indoMonths' => GroupedPipelineService::INDO_MONTHS,
            'rows' => $rows,
            'monthlyRows' => $monthlyRows,
            'batchId' => $fc['batch_id'],
            'isFiltered' => $fc['is_filtered'],
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function prediksiBulanan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('prediksi-bulanan');
        $params = $this->resolveFilterParams($request, $pipeline);
        $fc = $pipeline->getForecastData(
            $params['datasetCode'],
            $params['filters'],
            $params['batchId'],
            $params['tahun'],
            $params['tahun'],
            false,
            $params['splitType']
        );
        $rows = collect($fc['monthly'] ?? [])->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $params);

        return view('analis.pages.prediksi-bulanan', array_merge($ctx, $params, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'rows' => $rows,
            'monthlyRows' => $rows,
            'batchId' => $fc['batch_id'],
            'isFiltered' => $fc['is_filtered'],
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function prediksiTahunan(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('prediksi-tahunan');
        $params = $this->resolveFilterParams($request, $pipeline);
        $endYear = (int) $request->query('end_year', 2035);
        if (!in_array($endYear, [2030, 2035], true)) {
            $endYear = 2035;
        }
        $fc = $pipeline->getForecastData(
            $params['datasetCode'],
            $params['filters'],
            $params['batchId'],
            2026,
            $endYear,
            false,
            $params['splitType']
        );
        $rows = collect($fc['yearly'] ?? [])->values();
        $monthlyRows = collect($fc['monthly'] ?? [])->where('tahun', 2026)->values();
        $visualCtx = $this->buildVisualAnalyticsContext($pipeline, $params);

        return view('analis.pages.prediksi-tahunan', array_merge($ctx, $params, $visualCtx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'endYear' => $endYear,
            'rows' => $rows,
            'monthlyRows' => $monthlyRows,
            'batchId' => $fc['batch_id'],
            'isFiltered' => $fc['is_filtered'],
            'splitRatio' => $fc['split_ratio'],
            'splitRows' => $fc['split_rows'],
        ]));
    }

    public function exportForecastCsv(Request $request, GroupedPipelineService $pipeline)
    {
        $scope = $request->query('scope', 'mingguan');
        $params = $this->resolveFilterParams($request, $pipeline);
        $start = $scope === 'tahunan' ? 2026 : $params['tahun'];
        $end = $scope === 'tahunan' ? 2035 : $params['tahun'];

        $fc = $pipeline->getForecastData(
            $params['datasetCode'],
            $params['filters'],
            $params['batchId'],
            $start,
            $end,
            false,
            $params['splitType']
        );
        $filename = "proyeksi_{$scope}_{$params['datasetSelection']}_{$start}_{$end}.csv";

        return response()->streamDownload(function () use ($scope, $fc) {
            $out = fopen('php://output', 'w');
            if ($scope === 'mingguan') {
                fputcsv($out, ['Tahun', 'Bulan', 'Minggu_Ke', 'Hari', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Label']);
                foreach ($fc['weekly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['bulan_nama'], 'Minggu ' . $r['minggu_ke'], $r['jumlah_hari'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            } elseif ($scope === 'bulanan') {
                fputcsv($out, ['Tahun', 'Bulan', 'Jumlah_Minggu', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Label']);
                foreach ($fc['monthly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['bulan_nama'], $r['jumlah_minggu'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            } else {
                fputcsv($out, ['Tahun', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Label']);
                foreach ($fc['yearly'] as $r) {
                    fputcsv($out, [$r['tahun'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
                }
            }
            fclose($out);
        }, $filename);
    }

    public function exportBatchExcel(PredictionBatch $batch, WorkbookExportService $exporter)
    {
        $this->logAudit('Unduh Excel Proyeksi Batch Analis', $batch->batch_id);
        return $exporter->downloadGroupedBatchExcel($batch, "proyeksi_analis_{$batch->batch_id}.xlsx", false);
    }
}
