<?php

namespace Database\Seeders;

use App\Models\AnalystExperiment;
use App\Models\AnalystFeatureDataset;
use App\Models\AnalystModel;
use App\Models\AnalystPrediction;
use App\Models\DatasetSplit;
use App\Models\DatasetVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnalisExperimentSeeder extends Seeder
{
    public function run(): void
    {
        $active = DatasetVersion::where('aktif', true)->first() ?? DatasetVersion::first();
        $dsV2 = DatasetVersion::where('kode', 'DS-V2')->first();

        $monthlyCounts = collect();
        $validWeeksCount = 152;
        if ($active) {
            $monthlyCounts = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $active->id)
                ->selectRaw("DATE_FORMAT(tanggal_lapor, '%Y-%m') as ym, COUNT(*) as total")
                ->groupBy('ym')
                ->orderBy('ym')
                ->get();

            $validWeeksCount = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $active->id)
                ->selectRaw("DATE_FORMAT(DATE_SUB(tanggal_lapor, INTERVAL WEEKDAY(tanggal_lapor) DAY), '%Y-%m-%d') as ws, COUNT(DISTINCT DATE(tanggal_lapor)) as day_cnt")
                ->groupBy('ws')
                ->havingRaw('day_cnt >= 6')
                ->count();
        }

        // Fitur Mingguan (Lag 1..4 & Rolling 4) + Bulanan (Lag 1..3 & Rolling 3) — Tanpa Lag 12 / Rolling 12
        $monthlyFeatures = [
            ['nama' => 'Tren_Waktu', 'tipe' => 'Integer', 'sumber' => 'Indeks Periode t', 'satuan' => 'Bulan ke-t', 'rumus' => 't - t0', 'lag' => '0 (deterministik)', 'tersedia' => true],
            ['nama' => 'Indeks_Bulan', 'tipe' => 'Integer (1..12)', 'sumber' => 'Tanggal_Lapor', 'satuan' => 'Bulan kalender', 'rumus' => 'MONTH(Tanggal_Lapor)', 'lag' => '0 (kalender)', 'tersedia' => true],
            ['nama' => 'Peristiwa_Kalender_Admin', 'tipe' => 'Integer (Count)', 'sumber' => 'calendar_events (Admin)', 'satuan' => 'Jumlah event/bln', 'rumus' => 'COUNT(event pada periode t)', 'lag' => '0 (diketahui sblm)', 'tersedia' => true],
            ['nama' => 'Lag_1', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-1)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 1)', 'lag' => '1 periode', 'tersedia' => true],
            ['nama' => 'Lag_2', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-2)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 2)', 'lag' => '2 periode', 'tersedia' => true],
            ['nama' => 'Lag_3', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-3)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 3)', 'lag' => '3 periode', 'tersedia' => true],
            ['nama' => 'Rolling_Mean_3_Shift', 'tipe' => 'Float', 'sumber' => 'case_count(t-1..t-3)', 'satuan' => 'Rata-rata kasus', 'rumus' => 'MEAN(y(t-1..t-3)).shift(1)', 'lag' => '1..3 (di-shift)', 'tersedia' => true],
        ];

        $weeklyFeatures = [
            ['nama' => 'Tren_Minggu', 'tipe' => 'Integer', 'sumber' => 'Indeks Minggu t', 'satuan' => 'Minggu ke-t', 'rumus' => 't - t0', 'lag' => '0 (deterministik)', 'tersedia' => true],
            ['nama' => 'Minggu_Dalam_Tahun', 'tipe' => 'Integer (1..53)', 'sumber' => 'Tanggal_Lapor', 'satuan' => 'ISO Week', 'rumus' => 'WEEK(Tanggal_Lapor)', 'lag' => '0 (kalender)', 'tersedia' => true],
            ['nama' => 'Peristiwa_Kalender_Admin', 'tipe' => 'Integer (Count)', 'sumber' => 'calendar_events (Admin)', 'satuan' => 'Event/minggu', 'rumus' => 'COUNT(event pada minggu t)', 'lag' => '0 (diketahui sblm)', 'tersedia' => true],
            ['nama' => 'Hari_Tanpa_Data_Flag', 'tipe' => 'Binary (0/1)', 'sumber' => 'daily_aggregates.ada_celah_data', 'satuan' => 'Flag celah', 'rumus' => '1 jika ada hari kosong (mis. 12 Agu 2024, 3 Feb 2025)', 'lag' => '0 (kualitas)', 'tersedia' => true],
            ['nama' => 'Lag_1', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-1)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 1)', 'lag' => '1 minggu', 'tersedia' => true],
            ['nama' => 'Lag_2', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-2)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 2)', 'lag' => '2 minggu', 'tersedia' => true],
            ['nama' => 'Lag_3', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-3)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 3)', 'lag' => '3 minggu', 'tersedia' => true],
            ['nama' => 'Lag_4', 'tipe' => 'Numeric', 'sumber' => 'case_count(t-4)', 'satuan' => 'Kasus', 'rumus' => 'y(t - 4)', 'lag' => '4 minggu', 'tersedia' => true],
            ['nama' => 'Rolling_Mean_4_Shift', 'tipe' => 'Float', 'sumber' => 'case_count(t-1..t-4)', 'satuan' => 'Rata-rata kasus', 'rumus' => 'MEAN(y(t-1..t-4)).shift(1)', 'lag' => '1..4 (di-shift)', 'tersedia' => true],
        ];

        $rawPeriods = max(36, $monthlyCounts->count());
        AnalystFeatureDataset::updateOrCreate(['feature_id' => 'FTR-BULANAN-V3'], [
            'nama' => 'Matriks Fitur Bulanan Eksperimental (Lag 1..3 & Rolling 3)',
            'versi' => 'v3.2',
            'dataset_version_id' => $active?->id,
            'dataset_clean_version' => $active?->versi ?? 'v3.2-2025Q4',
            'aggregate_id' => 'AGG-BULANAN-V3',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Bulanan',
            'dimensi' => 'Total',
            'rentang' => '01 Jan 2023 s.d. 31 Des 2025',
            'n_raw_periods' => $rawPeriods,
            'n_context_lag' => 3,
            'n_supervised' => max(2, $rawPeriods - 3),
            'n_features' => count($monthlyFeatures),
            'feature_list_json' => $monthlyFeatures,
            'status' => 'USED',
            'pembuat' => 'rina.analis',
            'waktu_buat' => '04 Des 2026, 14:30 WIB',
        ]);

        AnalystFeatureDataset::updateOrCreate(['feature_id' => 'FTR-MINGGUAN-V3'], [
            'nama' => 'Matriks Fitur Mingguan Nasional (Lag 1..4, Rolling 4 & Flag Celah)',
            'versi' => 'v3.2',
            'dataset_version_id' => $active?->id,
            'dataset_clean_version' => $active?->versi ?? 'v3.2-2025Q4',
            'aggregate_id' => 'AGG-MINGGUAN-V3',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Mingguan',
            'dimensi' => 'Total',
            'rentang' => '01 Jan 2023 s.d. 31 Des 2025',
            'n_raw_periods' => max(140, $validWeeksCount),
            'n_context_lag' => 4,
            'n_supervised' => max(10, $validWeeksCount - 4),
            'n_features' => count($weeklyFeatures),
            'feature_list_json' => $weeklyFeatures,
            'status' => 'USED',
            'pembuat' => 'rina.analis',
            'waktu_buat' => '04 Des 2026, 14:35 WIB',
        ]);

        // Cleanup deprecated FTR-HARIAN-V3 if exists
        AnalystFeatureDataset::where('feature_id', 'FTR-HARIAN-V3')->delete();

        AnalystFeatureDataset::updateOrCreate(['feature_id' => 'FTR-BULANAN-V2'], [
            'nama' => 'Matriks Fitur Bulanan Semester 1 2025 (Arsip)',
            'versi' => 'v2.1',
            'dataset_version_id' => $dsV2?->id,
            'dataset_clean_version' => $dsV2?->versi ?? 'v2.1-2025Q2',
            'aggregate_id' => 'AGG-BULANAN-V2',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Bulanan',
            'dimensi' => 'Total',
            'rentang' => '01 Jan 2023 s.d. 30 Jun 2025',
            'n_raw_periods' => 30,
            'n_context_lag' => 3,
            'n_supervised' => 27,
            'n_features' => count($monthlyFeatures),
            'feature_list_json' => $monthlyFeatures,
            'status' => 'SUPERSEDED',
            'pembuat' => 'rina.analis',
            'waktu_buat' => '18 Nov 2026, 09:40 WIB',
        ]);

        $splitMonthly = DatasetSplit::where('split_id', 'SPL-2026-01')->first();
        $splitWeekly = DatasetSplit::where('split_id', 'SPL-2026-02')->first();
        $mdlLrMgg = AnalystModel::where('kode', 'MDL-LR-MGG-01')->first();
        $mdlRfMgg = AnalystModel::where('kode', 'MDL-RF-MGG-01')->first();
        $mdlLrBln = AnalystModel::where('kode', 'MDL-LR-04')->first();
        $mdlRfBln = AnalystModel::where('kode', 'MDL-RF-04')->first();

        // Real benchmark numbers from data_kasus_bersih.csv + Baseline Naive comparison
        AnalystExperiment::updateOrCreate(['experiment_id' => 'EXP-2026-01'], [
            'split_id' => $splitWeekly?->split_id ?? 'SPL-2026-02',
            'dataset_split_id' => $splitWeekly?->id,
            'analyst_model_id' => $mdlLrMgg?->id,
            'algoritma' => 'Linear Regression',
            'versi' => 'v3.2-Mingguan',
            'target' => 'case_count (Mingguan)',
            'fitur_summary' => '9 fitur (Tren, ISO Week, Kalender Admin, Flag Celah, Lag 1..4, Rolling 4)',
            'parameter_summary' => 'OLS (fit_intercept=True), StandardScaler(fit_train_only=True)',
            'preprocessing_summary' => 'StandardScaler(fit_train_only=true), minggu terpotong dikecualikan',
            'seed' => 42,
            'library_version' => 'Python 3.11 / scikit-learn 1.5.2',
            'durasi' => '2 detik',
            'train_mae' => 23.40,
            'train_rmse' => 29.80,
            'train_smape' => 6.45,
            'train_r2' => 0.42,
            'test_mae' => 33.60,
            'test_rmse' => 42.10,
            'test_smape' => 7.91,
            'test_r2' => 0.11,
            'baseline_naive_smape' => 9.36,
            'baseline_naive_mae' => 39.80,
            'baseline_naive_rmse' => 48.90,
            'beats_baseline' => true,
            'diff_mode' => false,
            'test_bias' => '+0,8%',
            'gap_smape' => '+1,46%',
            'overfitting_level' => 'Rendah',
            'test_predictions_json' => [],
            'status' => 'ACTIVE',
            'alasan_rekomendasi' => 'Satu-satunya konfigurasi awal yang mengalahkan Baseline Naive (sMAPE 7,91% vs Naive 9,36%) dan R² positif (0,11).',
            'keterbatasan' => 'Evaluasi walk-forward horizon penuh masih menghasilkan sMAPE lebih baik dari naive; perlu pemantauan drift saat data 2026 masuk.',
            'catatan_review' => 'Lolos Gerbang Baseline Naive -> ditetapkan sebagai model aktif Mingguan.',
            'pembuat' => 'rina.analis',
            'waktu_eksperimen' => '04 Des 2026, 15:25 WIB',
        ]);

        AnalystExperiment::updateOrCreate(['experiment_id' => 'EXP-2026-02'], [
            'split_id' => $splitWeekly?->split_id ?? 'SPL-2026-02',
            'dataset_split_id' => $splitWeekly?->id,
            'analyst_model_id' => $mdlRfMgg?->id,
            'algoritma' => 'Random Forest Regressor',
            'versi' => 'v3.2-Mingguan',
            'target' => 'case_count (Mingguan)',
            'fitur_summary' => '9 fitur (Lag 1..4, Rolling 4)',
            'parameter_summary' => 'n_estimators=200, max_depth=8, random_state=42',
            'preprocessing_summary' => 'StandardScaler(fit_train_only=true), level langsung (tanpa diff_mode)',
            'seed' => 42,
            'library_version' => 'Python 3.11 / scikit-learn 1.5.2',
            'durasi' => '4 detik',
            'train_mae' => 12.10,
            'train_rmse' => 15.80,
            'train_smape' => 3.40,
            'train_r2' => 0.88,
            'test_mae' => 62.40,
            'test_rmse' => 76.20,
            'test_smape' => 15.53,
            'test_r2' => -1.85,
            'baseline_naive_smape' => 9.36,
            'baseline_naive_mae' => 39.80,
            'baseline_naive_rmse' => 48.90,
            'beats_baseline' => false,
            'diff_mode' => false,
            'test_bias' => '-12,4%',
            'gap_smape' => '+12,13%',
            'overfitting_level' => 'Tinggi',
            'test_predictions_json' => [],
            'status' => 'TESTED',
            'alasan_rekomendasi' => 'Tidak direkomendasikan aktif karena kalah dari Baseline Naive (15,53% vs 9,36%) akibat tidak mampu mengekstrapolasi tren naik.',
            'keterbatasan' => 'Dapat diuji ulang menggunakan mode selisih antarperiode (diff_mode=true) untuk mengurangi bias plafon pohon.',
            'catatan_review' => 'Diblokir oleh Gerbang Baseline Naive; tetap tampil sebagai pembanding.',
            'pembuat' => 'rina.analis',
            'waktu_eksperimen' => '04 Des 2026, 15:28 WIB',
        ]);

        AnalystExperiment::updateOrCreate(['experiment_id' => 'EXP-2026-03'], [
            'split_id' => $splitMonthly?->split_id ?? 'SPL-2026-01',
            'dataset_split_id' => $splitMonthly?->id,
            'analyst_model_id' => $mdlLrBln?->id,
            'algoritma' => 'Linear Regression',
            'versi' => 'v3.2-Bulanan (Eksperimental)',
            'target' => 'case_count (Bulanan)',
            'fitur_summary' => '7 fitur (Tren, Kalender, Kalender Admin, Lag 1..3, Rolling 3)',
            'parameter_summary' => 'OLS (fit_intercept=True), StandardScaler(fit_train_only=True)',
            'preprocessing_summary' => 'StandardScaler(fit_train_only=true), 33 baris supervised (23 TRAIN / 10 TEST)',
            'seed' => 42,
            'library_version' => 'Python 3.11 / scikit-learn 1.5.2',
            'durasi' => '1 detik',
            'train_mae' => 78.50,
            'train_rmse' => 98.20,
            'train_smape' => 5.20,
            'train_r2' => 0.72,
            'test_mae' => 185.20,
            'test_rmse' => 221.40,
            'test_smape' => 9.69,
            'test_r2' => -0.87,
            'baseline_naive_smape' => 8.87,
            'baseline_naive_mae' => 168.00,
            'baseline_naive_rmse' => 199.50,
            'beats_baseline' => false,
            'diff_mode' => false,
            'test_bias' => '-4,1%',
            'gap_smape' => '+4,49%',
            'overfitting_level' => 'Sedang',
            'test_predictions_json' => [],
            'status' => 'TESTED',
            'alasan_rekomendasi' => 'Model Bulanan berstatus Eksperimental. Dengan hanya 33 baris supervised, LR Bulanan (9,69%) masih tipis di bawah Baseline Naive (8,87%).',
            'keterbatasan' => 'Jumlah observasi bulanan terbatas (36 bulan awal) menyebabkan R² out-of-sample negatif (-0,87).',
            'catatan_review' => 'Tidak boleh diberi lampu HIJAU karena kalah dari Baseline Naive.',
            'pembuat' => 'rina.analis',
            'waktu_eksperimen' => '04 Des 2026, 15:30 WIB',
        ]);

        AnalystExperiment::updateOrCreate(['experiment_id' => 'EXP-2025-07'], [
            'split_id' => $splitMonthly?->split_id ?? 'SPL-2026-01',
            'dataset_split_id' => $splitMonthly?->id,
            'analyst_model_id' => $mdlRfBln?->id,
            'algoritma' => 'Random Forest Regressor',
            'versi' => 'v3.2-Bulanan (Eksperimental)',
            'target' => 'case_count (Bulanan)',
            'fitur_summary' => '7 fitur (Lag 1..3, Rolling 3)',
            'parameter_summary' => 'n_estimators=200, max_depth=8, random_state=42',
            'preprocessing_summary' => 'StandardScaler(fit_train_only=true)',
            'seed' => 42,
            'library_version' => 'Python 3.11 / scikit-learn 1.5.2',
            'durasi' => '2 detik',
            'train_mae' => 38.40,
            'train_rmse' => 48.20,
            'train_smape' => 2.55,
            'train_r2' => 0.93,
            'test_mae' => 412.60,
            'test_rmse' => 451.80,
            'test_smape' => 23.02,
            'test_r2' => -5.93,
            'baseline_naive_smape' => 8.87,
            'baseline_naive_mae' => 168.00,
            'baseline_naive_rmse' => 199.50,
            'beats_baseline' => false,
            'diff_mode' => false,
            'test_bias' => '-20,1%',
            'gap_smape' => '+20,47%',
            'overfitting_level' => 'Tinggi',
            'test_predictions_json' => [],
            'status' => 'TESTED',
            'alasan_rekomendasi' => 'Kalah jauh dari Baseline Naive (23,02% vs 8,87%). RF level tidak mengekstrapolasi tren naik pada 2025.',
            'keterbatasan' => 'Perlu dicoba mode diff_mode atau fitur lebih hemat agar tidak overfit di 23 titik latih.',
            'pembuat' => 'rina.analis',
            'waktu_eksperimen' => '04 Des 2026, 15:32 WIB',
        ]);

        // Historical withdrawn publication record
        AnalystPrediction::updateOrCreate(['kode' => 'PRD-2025-11'], [
            'judul' => 'Proyeksi Kasus Cybercrime Semester II 2025 (Versi Lama)',
            'versi' => 'v0.9',
            'status' => 'DITARIK',
            'sumber_data' => 'TS-Bulanan-v2.1 (Split SPL-2025-07)',
            'split_id' => 'SPL-2025-07',
            'model_lr' => 'MDL-LR-03 (v2.1)',
            'model_rf' => 'MDL-RF-03 (v2.1)',
            'granularitas' => 'Bulanan',
            'horizon' => '3 Bulan (Jul - Sep 2025)',
            'pembuat' => 'rina.analis',
            'waktu' => '18 Nov 2026, 11:00 WIB',
            'ci_method' => 'Empirical Residual 95% CI (Arsip Pra-Gerbang v2.1; data ditarik 18 Nov 2026).',
            'ringkasan_temuan' => 'Publikasi awal berbasis model RF v2.1 sebelum penerapan Gerbang Baseline Naive.',
            'keterbatasan' => 'Ditarik setelah evaluasi ulang menunjukkan RF kalah dari Baseline Naive pada tren naik.',
            'alasan_tarik' => 'Digantikan oleh publikasi berbasis 4 konfigurasi dan Gerbang Baseline Naive (DS-V3).',
            'rows_json' => [
                ['periode' => 'Jul 2025', 'lr' => 1820, 'rf' => 1790, 'bawah' => 1650, 'atas' => 1990, 'selisih' => 30, 'dipotong_nol' => false],
                ['periode' => 'Agu 2025', 'lr' => 1845, 'rf' => 1805, 'bawah' => 1665, 'atas' => 2015, 'selisih' => 40, 'dipotong_nol' => false],
                ['periode' => 'Sep 2025', 'lr' => 1880, 'rf' => 1820, 'bawah' => 1680, 'atas' => 2040, 'selisih' => 60, 'dipotong_nol' => false],
            ],
        ]);
    }
}
