<?php

namespace Database\Seeders;

use App\Models\AnalystModel;
use App\Models\AnalystPrediction;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use App\Models\SystemNotification;
use App\Services\PredictionBatchOrchestratorService;
use App\Services\PublishedForecastService;
use Illuminate\Database\Seeder;

class PredictionBatchSeeder extends Seeder
{
    public function run(): void
    {
        $dataset = DatasetVersion::where('aktif', true)->first() ?? DatasetVersion::first();

        if ($dataset) {
            $dataset->update([
                'sumber' => 'CSV Bersih (data_kasus_bersih.csv)',
                'format_berkas' => 'CSV',
                'jumlah_kolom' => 15,
                'periode_mulai' => $dataset->periode_mulai ?? '2023-01-01',
                'periode_selesai' => $dataset->periode_selesai ?? '2025-12-31',
                'status_std' => 'Approved/Official',
                'tanggal_berlaku' => $dataset->tanggal_berlaku ?? '2026-12-01',
            ]);
        }

        // Jalankan 4 konfigurasi ML riil + Skenario Proyeksi 2026-2035 langsung dari 60.583 baris data_kasus_bersih.csv
        $orchestrator = app(PredictionBatchOrchestratorService::class);
        $batch = PredictionBatch::where('idempotency_key', 'seed-batch-2026-001')->first();
        if ($batch) {
            // Hapus item lama jika masih berhorizon 12 minggu / 6 bulan agar diperbarui menjadi 52 minggu (Jan-Des) & 12 bulan (Jan-Des)
            $wkCnt = count($batch->items()->where('config_code', 'LR_WEEKLY')->first()?->forecast_results_json ?? []);
            $moCnt = count($batch->items()->where('config_code', 'LR_MONTHLY')->first()?->forecast_results_json ?? []);
            if ($wkCnt < 52 || $moCnt < 12) {
                $batch->items()->delete();
                $batch->reconciliation()->delete();
                $batch->delete();
                $batch = null;
            }
        }
        if (!$batch) {
            $batch = $orchestrator->runAllFourConfigurations(
                username: 'rina.analis',
                datasetId: $dataset?->id,
                startYear: 2026,
                weeklyHorizonWeeks: 52,
                monthlyHorizon: 12,
                idempotencyKey: 'seed-batch-2026-001',
                reconcileMethod: 'Top-Down Proportional Scaling',
                rfDiffMode: false,
            );
        }

        $batch->update([
            'batch_id' => 'BATCH-2026-001',
            'publication_status' => 'Published',
            'published_by' => 'rina.analis',
            'published_at' => now()->subDays(1),
            'ringkasan_temuan' => 'Publikasi resmi hanya memuat model yang lolos gerbang (LR Mingguan & konfigurasi WOM M1-M4 yang lolos uji multi-horizon H=4/8/12) beserta 3 Skenario Proyeksi M1-M4 2026–2035 (Simulasi Skenario / Bukan Prediksi Teruji) pada data simulasi data_kasus_bersih.csv (60.583 baris).',
            'keterbatasan' => 'Data historis berhenti 31 Des 2025; prakiraan 1–12 minggu (Prediksi Teruji), 13–52 minggu (Proyeksi Indikatif), >52 minggu / 2027–2035 (Simulasi Skenario / Bukan Prediksi Teruji). Model yang kalah Baseline Naive atau sMAPE > 20% tetap berstatus DRAFT Analis dan diblokir dari Pimpinan.',
            'reviewer_notes' => 'Gerbang kelayakan publikasi per konfigurasi (sMAPE <= 20% DAN kalahkan Baseline Naive), definisi M1–M4 laju harian, backtest H=4/8/12, dan RF diff_mode telah diterapkan.',
            'decision_rationale' => 'PRD-2026-01 ditarik karena memuat konfigurasi yang diblokir; PRD-2026-02 diterbitkan khusus untuk model lolos gerbang.',
        ]);

        // Sinkronkan pipeline Week-of-Month (LR_WOM, RF_WOM Diff Mode, Skenario M1-M4 2026-2035)
        $orchestrator->syncWomForecastsForBatch($batch, $dataset?->id, 'rina.analis');

        // Sinkronkan metrik & gerbang kelayakan per item batch riil
        foreach ($batch->items()->get() as $it) {
            PublishedForecastService::syncItemEligibility($it);
        }

        $items = $batch->items()->get()->keyBy('config_code');
        $mapModels = [
            'LR_WEEKLY' => 'MDL-LR-MGG-01',
            'RF_WEEKLY' => 'MDL-RF-MGG-01',
            'LR_MONTHLY' => 'MDL-LR-04',
            'RF_MONTHLY' => 'MDL-RF-04',
        ];
        foreach ($mapModels as $cfgCode => $mdlCode) {
            $item = $items->get($cfgCode);
            $mdl = AnalystModel::where('kode', $mdlCode)->first();
            if ($item && $mdl) {
                $m = $item->eval_metrics_json ?? [];
                $beats = (bool) ($item->lolos_baseline_naive ?? ($m['beats_baseline'] ?? false));
                $mdl->update([
                    'smape' => $m['test_smape'] ?? $mdl->smape,
                    'rmse' => $m['test_rmse'] ?? $mdl->rmse,
                    'mae' => $m['test_mae'] ?? $mdl->mae,
                    'r2' => $m['test_r2'] ?? $mdl->r2,
                    'status' => ($item->boleh_publikasi && $cfgCode === 'LR_WEEKLY') ? 'AKTIF' : 'DRAFT',
                    'lampu' => \App\Support\ArtifactStatus::normalizeLamp(null, $m['test_smape'] ?? null, $m['test_r2'] ?? null, $beats),
                ]);
            }
        }

        $rec = $batch->reconciliation()->latest('id')->first();
        $lrWeeklyItem = $items->get('LR_WEEKLY');
        $monthlyItem = $items->get('LR_MONTHLY');
        $weeklyRowsOnlyLr = array_slice(
            array_map(fn ($r) => array_merge($r, ['rf' => null, 'selisih' => null]), $lrWeeklyItem?->reconciled_results_json ?: ($lrWeeklyItem?->forecast_results_json ?? [])),
            0,
            12
        );
        $monthlyRowsLegacy = array_slice($monthlyItem?->forecast_results_json ?? [], 0, 12);

        // Versi lama PRD-2026-01 ditarik (immutable record tetap tersimpan dengan status DITARIK)
        AnalystPrediction::updateOrCreate(['kode' => 'PRD-2026-01'], [
            'prediction_batch_id' => $batch->id,
            'batch_code' => $batch->batch_id,
            'config_code' => 'LEGACY_4_CONFIG',
            'judul' => 'Proyeksi Terpadu 4 Konfigurasi Kasus Cybercrime (Versi Sebelum Gerbang)',
            'versi' => 'v1.0',
            'status' => 'DITARIK',
            'publication_status_std' => 'Withdrawn',
            'is_simulation' => true,
            'sumber_data' => ($dataset?->versi ?? 'v3.2-2025Q4') . ' (BATCH-2026-001)',
            'split_id' => $batch->split_manifest_id,
            'feature_set_id' => $batch->feature_set_id,
            'reconciliation_id' => $rec?->reconciliation_id,
            'model_lr' => 'MDL-LR-MGG-01 / MDL-LR-04',
            'model_rf' => 'MDL-RF-MGG-01 / MDL-RF-04',
            'granularitas' => 'Mingguan / Bulanan',
            'target_type' => 'case_count',
            'horizon' => '6 Bulan (Jan - Jun 2026) / 12 Minggu',
            'pembuat' => 'rina.analis',
            'published_by' => 'rina.analis',
            'published_at' => now()->subDays(2),
            'waktu' => '05 Des 2026, 09:00 WIB',
            'alasan_tarik' => 'Ditarik oleh gerbang kelayakan publikasi karena memuat RF Mingguan & LR Bulanan yang kalah dari Baseline Naive serta RF Bulanan dengan sMAPE TEST 21,97% (> 20%). Digantikan oleh PRD-2026-02 (hanya LR Mingguan).',
            'alasan_penolakan' => ['RF_WEEKLY: Kalah dari Baseline Naive', 'LR_MONTHLY: Kalah dari Baseline Naive', 'RF_MONTHLY: Kalah dari Baseline Naive & sMAPE TEST > 20%'],
            'ringkasan_temuan' => 'Publikasi awal sebelum penerapan penapisan gerbang per konfigurasi.',
            'keterbatasan' => $batch->keterbatasan,
            'ci_method' => 'Empirical Residual 95% CI (Arsip DITARIK pra-gerbang; mencakup evaluasi 4 konfigurasi awal).',
            'rows_json' => $monthlyRowsLegacy,
        ]);

        // Terbitkan versi baru PRD-2026-02 yang HANYA memuat LR Mingguan (lolos gerbang)
        AnalystPrediction::updateOrCreate(['kode' => 'PRD-2026-02'], [
            'prediction_batch_id' => $batch->id,
            'batch_code' => $batch->batch_id,
            'config_code' => 'LR_WEEKLY',
            'judul' => 'Proyeksi Resmi LR Mingguan Kasus Cybercrime (12 Minggu Lolos Gerbang Naive)',
            'versi' => 'v2.0',
            'status' => 'DIPUBLIKASI',
            'publication_status_std' => 'Published',
            'is_simulation' => true,
            'sumber_data' => ($dataset?->versi ?? 'v3.2-2025Q4') . ' (BATCH-2026-001)',
            'split_id' => $batch->split_manifest_id,
            'feature_set_id' => $batch->feature_set_id,
            'reconciliation_id' => $rec?->reconciliation_id,
            'model_lr' => 'MDL-LR-MGG-01 (LR Mingguan)',
            'model_rf' => 'Diblokir oleh Gerbang Kelayakan (Kalah Baseline Naive / sMAPE > 20%)',
            'granularitas' => 'Mingguan (Senin-Minggu)',
            'target_type' => 'case_count',
            'horizon' => '12 Minggu (LR Mingguan)',
            'pembuat' => 'rina.analis',
            'published_by' => 'rina.analis',
            'published_at' => now()->subDays(1),
            'waktu' => '23 Des 2026, 20:45 WIB',
            'alasan_penolakan' => [],
            'ringkasan_temuan' => $batch->ringkasan_temuan,
            'keterbatasan' => $batch->keterbatasan,
            'ci_method' => 'Empirical Residual 95% CI untuk LR Mingguan (model lolos Baseline Naive & sMAPE TEST <= 20%; nilai prediksi periode t+1 dipakai sebagai lag untuk t+2).',
            'rows_json' => $weeklyRowsOnlyLr,
        ]);

        // Skenario Proyeksi Tahunan 2026–2035 (DRAFT Analis — agar filter granularitas Tahunan selalu menampilkan data riil tanpa menyentuh gerbang Pimpinan)
        $scenData = app(PublishedForecastService::class)->buildProjectionScenarios($batch, $dataset?->id);
        $scenRows = collect($scenData['rows'] ?? [])->map(function ($r) {
            $tren = (int) round((float) ($r['tren_berlanjut'] ?? 0));
            $melambat = (int) round((float) ($r['melambat'] ?? 0));
            $stagnan = (int) round((float) ($r['stagnan'] ?? 0));
            return [
                'periode' => (string) ($r['tahun'] ?? ''),
                'tahun' => (int) ($r['tahun'] ?? 2026),
                'lr' => $tren,
                'rf' => $melambat,
                'bawah' => min($stagnan, $melambat, $tren),
                'atas' => max($stagnan, $melambat, $tren),
                'selisih' => abs($tren - $melambat),
                'stagnan' => $stagnan,
                'horizon_tier' => $r['label'] ?? 'Simulasi Skenario (Bukan Prediksi Teruji)',
                'dipotong_nol' => false,
            ];
        })->values()->all();

        if (!empty($scenRows)) {
            AnalystPrediction::updateOrCreate(['kode' => 'PRD-SCEN-2026-001'], [
                'prediction_batch_id' => $batch->id,
                'batch_code' => $batch->batch_id,
                'config_code' => 'SCENARIO_YEARLY',
                'judul' => 'Skenario Proyeksi Tahunan 2026–2035 (Ilustrasi 3 Skenario Tren • Non-ML)',
                'versi' => 'v1.0-Skenario',
                'status' => 'DRAFT',
                'publication_status_std' => 'Draft',
                'is_simulation' => true,
                'sumber_data' => ($dataset?->versi ?? 'v3.2-2025Q4') . ' (BATCH-2026-001)',
                'split_id' => $batch->split_manifest_id ?? 'SPL-2026-02',
                'feature_set_id' => $batch->feature_set_id ?? 'FTR-BULANAN-V3',
                'reconciliation_id' => $rec?->reconciliation_id,
                'model_lr' => 'Skenario Tren Berlanjut (OLS 2023–2025)',
                'model_rf' => 'Skenario Melambat (Slope x 0,8/thn) & Stagnan',
                'granularitas' => 'Tahunan (Skenario 2026–2035)',
                'target_type' => 'case_count',
                'horizon' => '10 Tahun (2026–2035 • Simulasi Skenario)',
                'pembuat' => 'rina.analis',
                'waktu' => now()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'ringkasan_temuan' => 'Ilustrasi 3 skenario tahunan (Tren Berlanjut, Melambat, Stagnan) berbasis laju historis 2023–2025 untuk perencanaan jangka panjang; model ML tahunan resmi dihentikan karena titik observasi terlalu sedikit.',
                'keterbatasan' => 'Bukan prediksi teruji ML dan tanpa interval kepercayaan statistik; kolom batas bawah/atas merepresentasikan rentang antar-skenario (Stagnan s.d. Tren Berlanjut).',
                'ci_method' => 'Rentang Skenario Tahunan (Stagnan s.d. Tren Berlanjut • Bukan Interval Kepercayaan Statistik 95%).',
                'last_actual_date' => '2025-12-31',
                'rows_json' => $scenRows,
            ]);
        }

        // Pastikan PRD-BATCH-2026-001 lama tidak tetap Published bila ada
        AnalystPrediction::where('kode', 'PRD-BATCH-2026-001')->update([
            'status' => 'DRAFT',
            'publication_status_std' => 'Draft',
        ]);

        // Perbarui notifikasi Pimpinan agar tidak mengklaim "publikasi 4 model"
        SystemNotification::where('target_role', 'Pimpinan')
            ->where('judul', 'like', '%4 Model%')
            ->update([
                'judul' => 'Publikasi Proyeksi Resmi PRD-2026-02 (Hanya LR Mingguan + Skenario 2026–2035) Tersedia',
                'isi' => 'Hanya LR Mingguan (sMAPE TEST 7,91%) yang lolos gerbang Baseline Naive & sMAPE <= 20% dan diterbitkan pada PRD-2026-02 bersama Skenario Proyeksi 2026–2035 (Data Simulasi). Model RF Mingguan, LR Bulanan, dan RF Bulanan diblokir.',
            ]);

        AuditLog::updateOrCreate(
            ['kode' => 'AUD-GATE-01'],
            [
                'waktu' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                'pengguna' => 'rina.analis',
                'peran' => 'Analis',
                'ip' => '127.0.0.1',
                'aksi' => 'Tarik PRD-2026-01 & Terbitkan PRD-2026-02 Khusus LR Mingguan (Gerbang Kelayakan)',
                'objek' => 'PRD-2026-01 -> PRD-2026-02',
                'sebelum' => 'PRD-2026-01 (DIPUBLIKASI - 4 Konfigurasi)',
                'sesudah' => 'PRD-2026-01 DITARIK; PRD-2026-02 DIPUBLIKASI (Hanya LR_WEEKLY)',
            ]
        );
    }
}
