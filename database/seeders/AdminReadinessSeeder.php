<?php

namespace Database\Seeders;

use App\Models\DatasetSplit;
use App\Models\DatasetVersion;
use App\Models\SystemJob;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminReadinessSeeder extends Seeder
{
    public function run(): void
    {
        $active = DatasetVersion::where('aktif', true)->first() ?? DatasetVersion::first();
        $dsV2 = DatasetVersion::where('kode', 'DS-V2')->first();

        $months = collect();
        $validWeeks = collect();
        if ($active) {
            $months = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $active->id)
                ->selectRaw("DATE_FORMAT(tanggal_lapor, '%Y-%m') as ym, COUNT(*) as cnt")
                ->groupBy('ym')
                ->orderBy('ym')
                ->pluck('ym');

            $validWeeks = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $active->id)
                ->selectRaw("DATE_FORMAT(DATE_SUB(tanggal_lapor, INTERVAL WEEKDAY(tanggal_lapor) DAY), '%Y-%m-%d') as ws, COUNT(DISTINCT DATE(tanggal_lapor)) as day_cnt")
                ->groupBy('ws')
                ->havingRaw('day_cnt >= 6')
                ->orderBy('ws')
                ->pluck('ws');
        }

        if ($months->count() < 24) {
            $months = collect();
            for ($i = 0; $i < 36; $i++) {
                $months->push(Carbon::parse('2023-01-01')->addMonths($i)->format('Y-m'));
            }
        }

        $totalMonths = $months->count();
        $contextLagMonths = 3; // Revisi Word: hapus lag 12 & rolling 12, gunakan lag 1..3 & rolling 3
        $supervisedMonths = max(2, $totalMonths - $contextLagMonths);
        $trainCountM = (int) floor($supervisedMonths * 0.70);
        $testCountM = $supervisedMonths - $trainCountM;

        $supervisedList = $months->slice($contextLagMonths)->values();
        $trainFirstYm = $supervisedList->get(0, '2023-04');
        $trainLastYm = $supervisedList->get(max(0, $trainCountM - 1), '2025-02');
        $testFirstYm = $supervisedList->get($trainCountM, '2025-03');
        $testLastYm = $supervisedList->last() ?? '2025-12';

        $trainStartM = Carbon::parse($trainFirstYm . '-01')->startOfMonth();
        $trainEndM = Carbon::parse($trainLastYm . '-01')->endOfMonth();
        $testStartM = Carbon::parse($testFirstYm . '-01')->startOfMonth();
        $testEndM = Carbon::parse($testLastYm . '-01')->endOfMonth();

        $activeApproved = $active && $active->status === 'Disetujui';
        $reconcileOk = SystemSetting::getValue('reconcile_selisih', '0') === '0';

        // 1. Primary Monthly Manifest (36 obs -> 3 konteks lag -> 33 supervised: 23 TRAIN / 10 TEST)
        DatasetSplit::updateOrCreate(['split_id' => 'SPL-2026-01'], [
            'versi' => 'v2.0',
            'dataset_version_id' => $active?->id,
            'dataset_clean_version' => $active?->versi ?? 'v3.2-2025Q4',
            'aggregate_id' => 'AGG-BULANAN-V3',
            'feature_dataset_id' => 'FTR-BULANAN-V3',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Bulanan',
            'split_ratio' => '70:30',
            'metode_split' => 'Kronologis (Walk-Forward / One-Step-Ahead)',
            'n_context_lag' => $contextLagMonths,
            'n_total' => $supervisedMonths,
            'n_train' => $trainCountM,
            'n_test' => $testCountM,
            'train_start' => $trainStartM->format('Y-m-d'),
            'train_end' => $trainEndM->format('Y-m-d'),
            'test_start' => $testStartM->format('Y-m-d'),
            'test_end' => $testEndM->format('Y-m-d'),
            'cut_off_date' => $trainEndM->format('Y-m-d'),
            'feature_columns' => ['Tren_Waktu', 'Indeks_Bulan', 'Peristiwa_Kalender_Admin', 'Lag_1', 'Lag_2', 'Lag_3', 'Rolling_Mean_3'],
            'preprocessing_manifest' => [
                'scaler' => 'StandardScaler (fit hanya pada TRAIN)',
                'imputasi' => 'Tidak ada imputasi nilai kosong dalam sistem (mempertahankan data_kasus_bersih.csv)',
                'outlier' => 'Opsi toggle Outlier_Kerugian pada tampilan finansial; target utama case_count',
                'seed' => 42,
                'catatan_seed' => 'Random seed untuk Random Forest; tanpa pengacakan urutan kronologis',
                'target_kontemporer_dikeluarkan' => true,
                'catatan_eksperimental' => 'Status Bulanan: Eksperimental (36 bulan -> 33 baris setelah Lag 3; bandingkan selalu dengan Baseline Naive)',
            ],
            'created_by' => 'rina.analis',
            'status' => ($activeApproved && $reconcileOk) ? 'VALID' : 'PERLU PERHATIAN',
            'validation_result' => [
                'sumber_disetujui' => $activeApproved,
                'agregat_sah' => $reconcileOk,
                'kronologis' => $trainEndM->lt($testStartM),
                'no_overlap' => true,
                'no_leakage' => true,
                'count_consistent' => ($trainCountM + $testCountM) === $supervisedMonths,
                'ringkasan' => "Kronologis valid: {$totalMonths} bulan -> {$contextLagMonths} konteks lag -> {$supervisedMonths} supervised ({$trainCountM} TRAIN + {$testCountM} TEST).",
            ],
            'source_checksum' => $active?->checksum ?? 'sha256:clean-csv-v3',
            'reconcile_status' => $reconcileOk ? 'SIAP DIGUNAKAN' : 'PERLU REKONSILIASI',
        ]);

        // 2. Primary Weekly Manifest (lag 1..4 & rolling 4, excluding partial/gapped weeks)
        $totalWeeks = max(140, $validWeeks->count());
        $weeklyLag = 4;
        $weeklySupervised = max(10, $totalWeeks - $weeklyLag);
        $weeklyTrain = (int) floor($weeklySupervised * 0.70);
        $weeklyTest = $weeklySupervised - $weeklyTrain;

        $wList = $validWeeks->slice($weeklyLag)->values();
        $wTrainStart = $wList->get(0, '2023-01-30');
        $wTrainEnd = $wList->get(max(0, $weeklyTrain - 1), '2025-02-10');
        $wTestStart = $wList->get($weeklyTrain, '2025-02-17');
        $wTestEnd = $wList->last() ?? '2025-12-22';

        DatasetSplit::updateOrCreate(['split_id' => 'SPL-2026-02'], [
            'versi' => 'v2.0',
            'dataset_version_id' => $active?->id,
            'dataset_clean_version' => $active?->versi ?? 'v3.2-2025Q4',
            'aggregate_id' => 'AGG-MINGGUAN-V3',
            'feature_dataset_id' => 'FTR-MINGGUAN-V3',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Mingguan',
            'split_ratio' => '70:30',
            'metode_split' => 'Kronologis (Walk-Forward / One-Step-Ahead)',
            'n_context_lag' => $weeklyLag,
            'n_total' => $weeklySupervised,
            'n_train' => $weeklyTrain,
            'n_test' => $weeklyTest,
            'train_start' => $wTrainStart,
            'train_end' => $wTrainEnd,
            'test_start' => $wTestStart,
            'test_end' => $wTestEnd,
            'cut_off_date' => $wTrainEnd,
            'feature_columns' => ['Tren_Minggu', 'Minggu_Dalam_Tahun', 'Peristiwa_Kalender_Admin', 'Hari_Tanpa_Data_Flag', 'Lag_1', 'Lag_2', 'Lag_3', 'Lag_4', 'Rolling_Mean_4'],
            'preprocessing_manifest' => [
                'scaler' => 'StandardScaler (fit hanya pada TRAIN)',
                'imputasi' => 'Kebijakan F-ADM-16: 10 hari kosong ditandai hari_tanpa_data; minggu terpotong dikeluarkan dari latih/uji',
                'outlier' => 'Opsi toggle Outlier_Kerugian pada tampilan finansial',
                'seed' => 42,
                'target_kontemporer_dikeluarkan' => true,
            ],
            'created_by' => 'rina.analis',
            'status' => ($activeApproved && $reconcileOk) ? 'VALID' : 'PERLU PERHATIAN',
            'validation_result' => [
                'sumber_disetujui' => $activeApproved,
                'agregat_sah' => $reconcileOk,
                'kronologis' => true,
                'no_overlap' => true,
                'no_leakage' => true,
                'count_consistent' => ($weeklyTrain + $weeklyTest) === $weeklySupervised,
                'ringkasan' => "Kronologis Mingguan valid: {$totalWeeks} minggu utuh -> {$weeklyLag} konteks lag -> {$weeklySupervised} supervised ({$weeklyTrain} TRAIN + {$weeklyTest} TEST).",
            ],
            'source_checksum' => $active?->checksum ?? 'sha256:clean-csv-v3',
            'reconcile_status' => $reconcileOk ? 'SIAP DIGUNAKAN' : 'PERLU REKONSILIASI',
        ]);

        // Clean up deprecated old split codes if not needed (SPL-2025-07 remains archived)
        DatasetSplit::updateOrCreate(['split_id' => 'SPL-2025-07'], [
            'versi' => 'v1.0',
            'dataset_version_id' => $dsV2?->id,
            'dataset_clean_version' => $dsV2?->versi ?? 'v2.1-2025Q2',
            'aggregate_id' => 'AGG-BULANAN-V2',
            'feature_dataset_id' => 'FTR-BULANAN-V2',
            'target' => 'case_count (Tanggal_Lapor)',
            'granularitas' => 'Bulanan',
            'split_ratio' => '70:30',
            'metode_split' => 'Kronologis (Walk-Forward)',
            'n_context_lag' => 3,
            'n_total' => 27,
            'n_train' => 19,
            'n_test' => 8,
            'train_start' => '2023-04-01',
            'train_end' => '2024-10-31',
            'test_start' => '2024-11-01',
            'test_end' => '2025-06-30',
            'cut_off_date' => '2024-10-31',
            'feature_columns' => ['Tren_Waktu', 'Indeks_Bulan', 'Lag_1', 'Lag_2', 'Lag_3', 'Rolling_Mean_3'],
            'preprocessing_manifest' => [
                'scaler' => 'StandardScaler (fit TRAIN only)',
                'seed' => 42,
                'target_kontemporer_dikeluarkan' => true,
            ],
            'created_by' => 'rina.analis',
            'status' => 'SUMBER KEDALUWARSA',
            'validation_result' => [
                'sumber_disetujui' => false,
                'agregat_sah' => true,
                'kronologis' => true,
                'no_overlap' => true,
                'no_leakage' => true,
                'count_consistent' => true,
                'ringkasan' => 'Versi arsip Semester 1 2025; digantikan oleh DS-V3 (60.583 baris data_kasus_bersih.csv).',
            ],
            'source_checksum' => $dsV2?->checksum ?? 'sha256:3c71b09e5a11...98a2',
            'reconcile_status' => 'ARSIP',
        ]);

        DatasetSplit::where('split_id', 'SPL-2024-12')->delete();

        $extraJobs = [
            ['kode' => 'JOB-911', 'jenis' => '[upload] Validasi Checksum & Skema 15 Kolom data_kasus_bersih.csv (60.583 baris)', 'target' => $active?->versi ?? 'v3.2-2025Q4', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-01 08:31:00'), 'durasi' => '12 detik'],
            ['kode' => 'JOB-912', 'jenis' => '[feature] Fitur Mingguan Lag(1..4)/Rolling(4) & Bulanan Lag(1..3)/Rolling(3)', 'target' => 'FTR-MINGGUAN-V3 / FTR-BULANAN-V3', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-04 14:40:00'), 'durasi' => '6 detik'],
            ['kode' => 'JOB-913', 'jenis' => '[split] Manifest Kronologis TRAIN/TEST (70:30) SPL-2026-01 & SPL-2026-02', 'target' => 'SPL-2026-02 / SPL-2026-01', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-04 14:45:00'), 'durasi' => '3 detik'],
            ['kode' => 'JOB-914', 'jenis' => '[testing] Uji Out-of-Sample + Pembanding Baseline Naive (4 Konfigurasi ML)', 'target' => 'LR & RF Mingguan / Bulanan', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-04 15:32:00'), 'durasi' => '5 detik'],
            ['kode' => 'JOB-915', 'jenis' => '[evaluation] Gerbang Baseline Naive & Seleksi Champion (Weekly LR)', 'target' => 'MDL-LR-MGG-01', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-04 15:35:00'), 'durasi' => '3 detik'],
            ['kode' => 'JOB-916', 'jenis' => '[prediction] Inferensi 4 Konfigurasi (12 Minggu & 6 Bulan) + Skenario Proyeksi 2026-2035', 'target' => 'BATCH-2026-001', 'status' => 'Selesai', 'waktu_mulai' => Carbon::parse('2026-12-04 16:05:00'), 'durasi' => '4 detik'],
        ];

        foreach ($extraJobs as $ej) {
            SystemJob::updateOrCreate(['kode' => $ej['kode']], $ej);
        }

        SystemSetting::setValue('mapping_version', 'MAP-v3.0 (15 Kolom CSV)');
        SystemSetting::setValue('mapping_effective_date', '01 Des 2026');
        SystemSetting::setValue('reconcile_status', $reconcileOk ? 'SIAP DIGUNAKAN' : 'PERLU REKONSILIASI');
    }
}
