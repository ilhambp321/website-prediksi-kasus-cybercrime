<?php

namespace App\Services;

use App\Models\PredictionBatch;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkbookExportService
{
    /**
     * Hasilkan berkas Excel (.xlsx) multi-sheet resmi.
     * Bila $publishedOnly = true (ekspor Pimpinan), seluruh angka forecast dari model yang diblokir
     * (tidak memenuhi gerbang Baseline Naive dan sMAPE <= 20%) dikeluarkan sepenuhnya.
     */
    public function downloadBatchExcel(PredictionBatch $batch, string $filename = 'laporan_prediksi_cybercrime.xlsx', bool $publishedOnly = false): StreamedResponse
    {
        $batch->loadMissing(['items', 'reconciliation', 'datasetVersion']);
        $spreadsheet = new Spreadsheet();
        $pubSvc = app(PublishedForecastService::class);

        $allItems = $batch->items->whereIn('config_code', ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY'])->values();
        $allowWeeklyLr = !$publishedOnly || $allItems->firstWhere('config_code', 'LR_WEEKLY')?->boleh_publikasi === true;
        $allowWeeklyRf = !$publishedOnly || $allItems->firstWhere('config_code', 'RF_WEEKLY')?->boleh_publikasi === true;
        $allowMonthlyLr = !$publishedOnly || $allItems->firstWhere('config_code', 'LR_MONTHLY')?->boleh_publikasi === true;
        $allowMonthlyRf = !$publishedOnly || $allItems->firstWhere('config_code', 'RF_MONTHLY')?->boleh_publikasi === true;

        // Sheet 1: Metadata & Evaluasi Model (berlabel Lolos / Diblokir)
        $sheetMeta = $spreadsheet->getActiveSheet();
        $sheetMeta->setTitle('Metadata_&_Evaluasi');
        $sheetMeta->fromArray([
            ['Prediction Batch ID', $batch->batch_id],
            ['Label Sumber Data', 'Data Simulasi (data_kasus_bersih.csv — 60.583 laporan, 2023–2025)'],
            ['Dataset ID & Versi', ($batch->dataset_kode ?? '-') . ' / ' . ($batch->dataset_versi ?? '-')],
            ['Feature Set ID', $batch->feature_set_id ?? '-'],
            ['Split Manifest ID', $batch->split_manifest_id ?? '-'],
            ['Reconciliation ID', $batch->reconciliation_id ?? '-'],
            ['Metode Rekonsiliasi', $batch->reconciliation_method ?? '-'],
            ['Status Publikasi', $batch->publication_status],
            ['Mode Ekspor', $publishedOnly ? 'Eksekutif Pimpinan (Hanya Model Lolos Gerbang Kelayakan)' : 'Teknis Analis Lengkap (Termasuk DRAFT Diblokir)'],
            ['Dibuat Oleh / Pada', $batch->created_by . ' / ' . ($batch->created_at?->format('Y-m-d H:i') ?? '-')],
            ['Dipublikasikan Oleh / Pada', ($batch->published_by ?? '-') . ' / ' . ($batch->published_at?->format('Y-m-d H:i') ?? '-')],
            ['Ringkasan Temuan', $batch->ringkasan_temuan ?? '-'],
            ['Keterbatasan', $batch->keterbatasan ?? '-'],
            [],
            ['Konfigurasi', 'Granularitas', 'Algoritma', 'Model ID & Versi', 'Status Proses', 'Train Start-End', 'Test Start-End', 'N_Train', 'N_Test', 'TEST MAE', 'TEST RMSE', 'TEST sMAPE (%)', 'TEST R2', 'Baseline Naive sMAPE (%)', 'Lolos Baseline?', 'Keputusan Gerbang', 'Alasan Penolakan'],
        ]);

        $rowNum = 16;
        foreach ($allItems as $it) {
            $m = $it->eval_metrics_json ?? [];
            $naiveSmape = $m['baseline_naive_smape'] ?? ($m['baseline_naive']['naive_smape'] ?? 'N/A');
            $beats = $it->lolos_baseline_naive !== null ? (bool) $it->lolos_baseline_naive : !empty($m['beats_baseline']);
            $boleh = $it->boleh_publikasi ? 'Lolos' : 'Diblokir';
            $reasons = !empty($it->alasan_penolakan) ? implode('; ', $it->alasan_penolakan) : '-';

            $sheetMeta->fromArray([[
                $it->config_code,
                $it->granularity,
                $it->algorithm,
                ($it->model_id ?? '-') . ' (' . ($it->model_version ?? '-') . ')',
                $it->status,
                ($it->training_start?->format('Y-m-d') ?? '-') . ' s.d. ' . ($it->training_end?->format('Y-m-d') ?? '-'),
                ($it->testing_start?->format('Y-m-d') ?? '-') . ' s.d. ' . ($it->testing_end?->format('Y-m-d') ?? '-'),
                $it->n_train,
                $it->n_test,
                $m['test_mae'] ?? 'N/A',
                $m['test_rmse'] ?? 'N/A',
                $m['test_smape'] ?? 'N/A',
                $m['test_r2'] ?? 'N/A',
                $naiveSmape,
                $beats ? 'Ya' : 'Tidak',
                $boleh,
                $reasons,
            ]], null, "A{$rowNum}");
            $rowNum++;
        }

        // Sheet 2: Prediksi Mingguan (4–12 Minggu)
        $weeklyItem = $allItems->firstWhere('config_code', 'LR_WEEKLY') ?? $allItems->firstWhere('config_code', 'RF_WEEKLY');
        $sheetWeek = $spreadsheet->createSheet();
        $sheetWeek->setTitle('Prediksi_Mingguan');
        $weekHeaders = ['Tahun', 'Bulan', 'No_Minggu', 'Tanggal_Awal', 'Tanggal_Akhir'];
        if ($allowWeeklyLr) {
            $weekHeaders[] = 'LR_Mentah';
            $weekHeaders[] = 'LR_Terkonsiliasi';
        }
        if ($allowWeeklyRf) {
            $weekHeaders[] = 'RF_Mentah';
            $weekHeaders[] = 'RF_Terkonsiliasi';
        }
        $weekHeaders[] = 'Batas_Bawah_95';
        $weekHeaders[] = 'Batas_Atas_95';
        $weekHeaders[] = 'Status';
        $sheetWeek->fromArray([$weekHeaders]);

        $rawWAll = $weeklyItem?->forecast_results_json ?? [];
        $recWAll = $weeklyItem?->reconciled_results_json ?? [];
        $rawW = $publishedOnly ? array_slice($rawWAll, 0, min(12, count($rawWAll))) : $rawWAll;
        $recW = $publishedOnly ? array_slice($recWAll, 0, min(12, count($recWAll))) : $recWAll;
        $rIdx = 2;
        if ($allowWeeklyLr || $allowWeeklyRf) {
            foreach ($rawW as $i => $w) {
                $rw = $recW[$i] ?? $w;
                $rowArr = [
                    $w['tahun'] ?? '-',
                    $w['bulan'] ?? '-',
                    $w['nomor_minggu'] ?? '-',
                    $w['tanggal_awal'] ?? '-',
                    $w['tanggal_akhir'] ?? '-',
                ];
                if ($allowWeeklyLr) {
                    $rowArr[] = $w['lr'] ?? 0;
                    $rowArr[] = $rw['lr'] ?? ($w['lr'] ?? 0);
                }
                if ($allowWeeklyRf) {
                    $rowArr[] = $w['rf'] ?? 0;
                    $rowArr[] = $rw['rf'] ?? ($w['rf'] ?? 0);
                }
                $rowArr[] = $w['bawah'] ?? 'N/A';
                $rowArr[] = $w['atas'] ?? 'N/A';
                $rowArr[] = $w['status'] ?? 'Valid';
                $sheetWeek->fromArray([$rowArr], null, "A{$rIdx}");
                $rIdx++;
            }
        } else {
            $sheetWeek->fromArray([['Belum ada model mingguan yang lolos uji gerbang kelayakan publikasi.']], null, 'A2');
        }

        // Sheet 3: Prediksi Bulanan (3–6 Bulan Eksperimental)
        $sheetMonth = $spreadsheet->createSheet();
        $sheetMonth->setTitle('Prediksi_Bulanan');
        if ($publishedOnly && !$allowMonthlyLr && !$allowMonthlyRf) {
            $sheetMonth->fromArray([
                ['Status', 'Belum ada model bulanan yang lolos uji (Diblokir oleh Gerbang Baseline Naive dan/atau ambang sMAPE <= 20%).'],
                ['Catatan Waktu', PublishedForecastService::MONTHLY_ELAPSED_NOTE],
            ]);
        } else {
            $lrSummary = $pubSvc->summarizeMonthlyForecast($batch, 'LR', 'mentah');
            $rfSummary = $pubSvc->summarizeMonthlyForecast($batch, 'RF', 'mentah');
            $sheetMonth->fromArray([
                ['Keterangan Waktu', PublishedForecastService::MONTHLY_ELAPSED_NOTE],
                ['Ringkasan LR (mentah)', 'Total: ' . $lrSummary['total'], 'Rata-rata: ' . $lrSummary['average'], 'Tertinggi: ' . ($lrSummary['highest']['bulan'] ?? '-') . ' (' . ($lrSummary['highest']['nilai_model'] ?? 0) . ')', 'Terendah: ' . ($lrSummary['lowest']['bulan'] ?? '-') . ' (' . ($lrSummary['lowest']['nilai_model'] ?? 0) . ')'],
            ]);
            $mHeaders = ['Tahun', 'Bulan'];
            if ($allowMonthlyLr) {
                $mHeaders[] = 'Prediksi_LR (mentah)';
            }
            if ($allowMonthlyRf) {
                $mHeaders[] = 'Prediksi_RF (mentah)';
            }
            $mHeaders[] = 'Batas_Bawah_95';
            $mHeaders[] = 'Batas_Atas_95';
            $mHeaders[] = 'Status';
            $sheetMonth->fromArray([$mHeaders], null, 'A4');

            $monthlyItem = $allItems->firstWhere('config_code', 'LR_MONTHLY') ?? $allItems->firstWhere('config_code', 'RF_MONTHLY');
            $rIdx = 5;
            foreach ($monthlyItem?->forecast_results_json ?? [] as $mRow) {
                $mArr = [$mRow['tahun'] ?? '-', $mRow['bulan'] ?? '-'];
                if ($allowMonthlyLr) {
                    $mArr[] = $mRow['lr'] ?? 0;
                }
                if ($allowMonthlyRf) {
                    $mArr[] = $mRow['rf'] ?? 0;
                }
                $mArr[] = $mRow['bawah'] ?? 'N/A';
                $mArr[] = $mRow['atas'] ?? 'N/A';
                $mArr[] = $mRow['status'] ?? 'Eksperimental';
                $sheetMonth->fromArray([$mArr], null, "A{$rIdx}");
                $rIdx++;
            }
            if (!$publishedOnly && !empty($rfSummary)) {
                // Keep summary parity check accessible in metadata
                $sheetMonth->fromArray([['Ringkasan RF (mentah)', 'Total: ' . $rfSummary['total'], 'Rata-rata: ' . $rfSummary['average']]], null, "A{$rIdx}");
            }
        }

        // Sheet 4: Skenario Proyeksi 2026–2035 (Bukan Prediksi Teruji)
        $scenarios = $pubSvc->buildProjectionScenarios($batch);
        $sheetScen = $spreadsheet->createSheet();
        $sheetScen->setTitle('Skenario_Proyeksi_2026_2035');
        $sheetScen->fromArray([
            ['Catatan', 'Data Simulasi (2023: 17.159 | 2024: 19.984 | 2025: 23.440). Bukan prediksi teruji ML; tanpa interval kepercayaan.'],
            ['Tahun', 'Tren_Berlanjut', 'Melambat', 'Stagnan', 'Interval_Kepercayaan', 'Keterangan'],
        ]);
        $rIdx = 3;
        foreach ($scenarios['rows'] ?? [] as $sRow) {
            $sheetScen->fromArray([[
                $sRow['tahun'] ?? '-',
                $sRow['tren_berlanjut'] ?? 0,
                $sRow['melambat'] ?? 0,
                $sRow['stagnan'] ?? 0,
                'Tidak Tersedia (Belum Diuji)',
                $sRow['horizon_note'] ?? '-',
            ]], null, "A{$rIdx}");
            $rIdx++;
        }

        // Sheet 5: Proyeksi Mingguan M1-M4 per Bulan (WOM 2026-2035) dengan Label Tingkat Keandalan
        if (\Illuminate\Support\Facades\Schema::hasTable('prediction_wom_forecasts')) {
            $sheetWom = $spreadsheet->createSheet();
            $sheetWom->setTitle('Proyeksi_M1_M4_WOM');
            $sheetWom->fromArray([
                ['Tahun', 'Bulan', 'Skenario / Model', 'Minggu_Ke', 'Jumlah_Hari', 'Kasus', 'Batas_Bawah', 'Batas_Atas', 'Tingkat_Keandalan'],
            ]);
            $womQuery = \App\Models\PredictionWomForecast::where('batch_id', $batch->batch_id)
                ->orderBy('config_code')->orderBy('skenario')->orderBy('tahun')->orderBy('bulan')->orderBy('minggu_ke');
            if ($publishedOnly) {
                $womQuery->where('boleh_publikasi', true);
            }
            $rIdx = 2;
            foreach ($womQuery->get() as $wr) {
                $srcLabel = $wr->config_code === 'SCENARIO' ? $wr->skenario : $wr->config_code;
                $sheetWom->fromArray([[
                    $wr->tahun,
                    PublishedForecastService::INDO_MONTHS[$wr->bulan] ?? $wr->bulan,
                    $srcLabel,
                    'M' . $wr->minggu_ke,
                    $wr->jumlah_hari,
                    $wr->kasus,
                    $wr->batas_bawah ?? '-',
                    $wr->batas_atas ?? '-',
                    $wr->tingkat_keandalan,
                ]], null, "A{$rIdx}");
                $rIdx++;
            }
        }

        // Sheet 6: Rekonsiliasi Hierarkis Mingguan -> Bulanan (hanya tampil angka model lolos bila publishedOnly)
        $sheetRec = $spreadsheet->createSheet();
        $sheetRec->setTitle('Rekonsiliasi_Mgg_ke_Bln');
        if ($publishedOnly) {
            $sheetRec->fromArray([
                ['Bulan', 'Jumlah_Mingguan_Mentah_LR', 'Mingguan_Terkonsiliasi_LR', 'Catatan'],
            ]);
            $rIdx = 2;
            foreach ($batch->reconciliation?->before_after_json['monthly_comparison'] ?? [] as $comp) {
                $sheetRec->fromArray([[
                    $comp['bulan'] ?? '-',
                    $allowWeeklyLr ? ($comp['weekly_sum_raw_lr'] ?? 0) : 'Diblokir',
                    $allowWeeklyLr ? ($comp['weekly_sum_reconciled_lr'] ?? 0) : 'Diblokir',
                    'Model RF Mingguan & Bulanan diblokir dari publikasi Pimpinan',
                ]], null, "A{$rIdx}");
                $rIdx++;
            }
        } else {
            $sheetRec->fromArray([
                ['Bulan', 'Jumlah_Mingguan_Mentah_LR', 'Model_Bulanan_LR (mentah)', 'Mingguan_Terkonsiliasi_LR', 'Jumlah_Mingguan_Mentah_RF', 'Model_Bulanan_RF (mentah)', 'Mingguan_Terkonsiliasi_RF'],
            ]);
            $rIdx = 2;
            foreach ($batch->reconciliation?->before_after_json['monthly_comparison'] ?? [] as $comp) {
                $sheetRec->fromArray([[
                    $comp['bulan'] ?? '-',
                    $comp['weekly_sum_raw_lr'] ?? 0,
                    $comp['monthly_model_raw_lr'] ?? 0,
                    $comp['weekly_sum_reconciled_lr'] ?? 0,
                    $comp['weekly_sum_raw_rf'] ?? 0,
                    $comp['monthly_model_raw_rf'] ?? 0,
                    $comp['weekly_sum_reconciled_rf'] ?? 0,
                ]], null, "A{$rIdx}");
                $rIdx++;
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ekspor Excel (.xlsx) untuk arsitektur 3 dataset terpisah (V1, V2, V3) x 2 target x LR/RF (2026-2035).
     */
    public function downloadGroupedBatchExcel(PredictionBatch $batch, string $filename = 'laporan_proyeksi_cybercrime.xlsx', bool $publishedOnly = false): StreamedResponse
    {
        $pipeline = app(GroupedPipelineService::class);
        $spreadsheet = new Spreadsheet();

        $sheetMeta = $spreadsheet->getActiveSheet();
        $sheetMeta->setTitle('Ringkasan_&_Model_12');
        $sheetMeta->fromArray([
            ['Batch ID', $batch->batch_id],
            ['Status Publikasi', $batch->publication_status],
            ['Mode Ekspor', $publishedOnly ? 'Eksekutif Pimpinan (Publikasi Resmi)' : 'Teknis Analis Lengkap'],
            ['Horizon Proyeksi', $batch->start_year . ' s.d. ' . ($batch->start_year + max(1, (int) $batch->yearly_horizon) - 1)],
            ['Catatan Penting', 'Dataset V1, V2, dan V3 tidak boleh dijumlahkan antar-dataset karena bersumber dari laporan yang sama.'],
            ['Keterangan Status', 'Output 2026-2035 berlabel Proyeksi / Skenario.'],
            ['Ringkasan Temuan', $batch->ringkasan_temuan ?? '-'],
            ['Keterbatasan', $batch->keterbatasan ?? '-'],
            [],
            ['Kode Model', 'Dataset', 'Target', 'Algoritma', 'sMAPE Test (%)', 'Naive sMAPE (%)', 'MAE', 'RMSE', 'R2', 'Overlap Train/Test', 'Status'],
        ]);

        $models = \App\Models\AnalystModel::where('status', 'AKTIF')
            ->whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->orderBy('dataset_code')
            ->orderBy('target_metric')
            ->orderBy('jenis')
            ->get();

        $rIdx = 11;
        foreach ($models as $m) {
            $sheetMeta->fromArray([[
                $m->kode,
                $m->dataset_code,
                $m->target_metric,
                $m->jenis,
                $m->smape,
                $m->naive_smape ?? 0,
                $m->mae,
                $m->rmse,
                $m->r2,
                $m->overlap_count ?? 0,
                $m->status,
            ]], null, "A{$rIdx}");
            $rIdx++;
        }

        foreach (['V1', 'V2', 'V3'] as $dsCode) {
            $fc = $pipeline->getForecastData($dsCode, [], $batch->batch_id, 2026, 2035, false);

            $sheetYearly = $spreadsheet->createSheet();
            $sheetYearly->setTitle("{$dsCode}_Proyeksi_2026_2035");
            $sheetYearly->fromArray([
                ['Tahun', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Jumlah_Kerugian_Rp', 'RF_Jumlah_Kerugian_Rp', 'Klasifikasi'],
            ]);
            $yrRow = 2;
            foreach ($fc['yearly'] ?? [] as $r) {
                $sheetYearly->fromArray([[
                    $r['tahun'],
                    $r['lr_kasus'],
                    $r['rf_kasus'],
                    $r['lr_kerugian_rp'],
                    $r['rf_kerugian_rp'],
                    $r['label_status'],
                ]], null, "A{$yrRow}");
                $yrRow++;
            }

            $sheetWeekly = $spreadsheet->createSheet();
            $sheetWeekly->setTitle("{$dsCode}_Mingguan_2026");
            $sheetWeekly->fromArray([
                ['Tahun', 'Bulan', 'Minggu_Ke', 'Hari', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp'],
            ]);
            $wkRow = 2;
            foreach ($fc['weekly'] ?? [] as $r) {
                if ((int) $r['tahun'] !== 2026) {
                    continue;
                }
                $sheetWeekly->fromArray([[
                    $r['tahun'],
                    $r['bulan_nama'],
                    'Minggu ' . $r['minggu_ke'],
                    $r['jumlah_hari'],
                    $r['lr_kasus'],
                    $r['rf_kasus'],
                    $r['lr_kerugian_rp'],
                    $r['rf_kerugian_rp'],
                ]], null, "A{$wkRow}");
                $wkRow++;
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
