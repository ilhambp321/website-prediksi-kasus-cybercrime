<?php

namespace Tests\Unit;

use App\Services\CybercrimeMlService;
use App\Services\PublishedForecastService;
use App\Support\ArtifactStatus;
use PHPUnit\Framework\TestCase;

class ArtifactStatusAndMlUnitTest extends TestCase
{
    public function test_model_status_and_lamp_normalization(): void
    {
        $this->assertSame('AKTIF', ArtifactStatus::normalizeModelStatus('ACTIVE'));
        $this->assertSame('AKTIF', ArtifactStatus::normalizeModelStatus('aktif'));
        $this->assertSame('DIARSIPKAN', ArtifactStatus::normalizeModelStatus('ARCHIVED'));
        $this->assertSame('DRAFT', ArtifactStatus::normalizeModelStatus(null));

        $this->assertTrue(ArtifactStatus::isModelActive('ACTIVE'));
        $this->assertTrue(ArtifactStatus::isModelActive('AKTIF'));
        $this->assertFalse(ArtifactStatus::isModelActive('DRAFT'));

        // Metric-based lamp normalization (sMAPE + R2 + Baseline Naive Gate)
        $this->assertSame('HIJAU', ArtifactStatus::normalizeLamp('kuning', 5.2, 0.88, true));
        $this->assertSame('KUNING', ArtifactStatus::normalizeLamp('hijau', 14.0, 0.50, true));
        $this->assertSame('KUNING', ArtifactStatus::normalizeLamp('hijau', 8.0, 0.25, false));
        $this->assertSame('MERAH', ArtifactStatus::normalizeLamp('hijau', 25.0, 0.40));
        $this->assertSame('MERAH', ArtifactStatus::normalizeLamp('hijau', 9.0, -0.45));

        $this->assertStringContainsString('bg-emerald-100', ArtifactStatus::lampBadgeClass('HIJAU'));
        $this->assertStringContainsString('bg-rose-100', ArtifactStatus::statusBadgeClass('DITARIK'));
        $this->assertSame('Published', ArtifactStatus::mapPublicationStatusLabel('DIPUBLIKASI'));
        $this->assertSame('In Review', ArtifactStatus::mapPublicationStatusLabel('REVIEW'));
        $this->assertSame('Approved/Official', ArtifactStatus::mapDatasetStatusLabel('Disetujui'));
    }

    public function test_real_python_ml_engine_train_evaluate_forecast_and_eda(): void
    {
        $script = __DIR__ . '/../../ml/cybercrime_ml.py';
        $this->assertFileExists($script);

        // Build 36 monthly synthetic observations (2023-01 .. 2025-12)
        $series = [];
        $start = new \DateTimeImmutable('2023-01-01');
        for ($i = 0; $i < 36; $i++) {
            $ym = $start->modify("+{$i} months")->format('Y-m');
            $series[] = [
                'ym' => $ym,
                'target' => round(1000 + $i * 15 + 80 * sin($i / 2.0), 1),
                'event_flag' => ($i % 6 === 0) ? 1 : 0,
            ];
        }

        $tmpDir = sys_get_temp_dir();
        $rfArtifact = $tmpDir . DIRECTORY_SEPARATOR . 'test_rf_' . uniqid() . '.pkl';
        $lrArtifact = $tmpDir . DIRECTORY_SEPARATOR . 'test_lr_' . uniqid() . '.pkl';

        try {
            $run = function (array $payload) use ($script): array {
                $descs = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                $proc = proc_open('python ' . escapeshellarg($script), $descs, $pipes, dirname($script));
                $this->assertIsResource($proc);
                fwrite($pipes[0], json_encode($payload));
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $code = proc_close($proc);
                $this->assertSame(0, $code, 'Python ML error: ' . $stderr);
                $decoded = json_decode((string) $stdout, true);
                $this->assertIsArray($decoded, 'Invalid JSON: ' . $stdout);
                return $decoded;
            };

            // 1. EDA
            $eda = $run(['command' => 'eda', 'series' => $series]);
            $this->assertTrue($eda['ok']);
            $this->assertArrayHasKey('adf_stat', $eda);
            $this->assertArrayHasKey('acf', $eda);
            $this->assertCount(36, $eda['ma3']);

            // 2. Train RF & LR with 70:30 chronological split (no TEST evaluation during train!)
            $rfTrain = $run([
                'command' => 'train',
                'series' => $series,
                'algoritma' => 'Random Forest Regressor',
                'train_pct' => 70,
                'n_context_lag' => 12,
                'lag_params' => '1,2,3,6,12',
                'rolling_params' => '3,6,12',
                'n_estimators' => 50,
                'seed' => 42,
                'artifact_path' => $rfArtifact,
            ]);
            $this->assertTrue($rfTrain['ok']);
            $this->assertFileExists($rfArtifact);
            $this->assertArrayNotHasKey('test_smape', $rfTrain);
            $this->assertSame(16, $rfTrain['n_train']);
            $this->assertSame(8, $rfTrain['n_test']);
            $this->assertGreaterThan(0, count($rfTrain['feature_columns']));
            $this->assertNotContains('status_kasus', array_map('strtolower', $rfTrain['feature_columns']));

            $lrTrain = $run([
                'command' => 'train',
                'series' => $series,
                'algoritma' => 'Linear Regression',
                'train_pct' => 70,
                'n_context_lag' => 12,
                'lag_params' => '1,2,3,6,12',
                'rolling_params' => '3,6,12',
                'seed' => 42,
                'artifact_path' => $lrArtifact,
            ]);
            $this->assertTrue($lrTrain['ok']);
            $this->assertFileExists($lrArtifact);
            $this->assertNotEmpty($lrTrain['lr_diagnostics']);

            // 3. Evaluate TEST (walk-forward vs one-step-ahead + baselines)
            $evalWf = $run([
                'command' => 'evaluate_test',
                'artifact_path' => $rfArtifact,
                'mode' => 'walk-forward',
            ]);
            $this->assertTrue($evalWf['ok']);
            $this->assertSame('walk-forward', $evalWf['mode']);
            $this->assertArrayHasKey('test_smape', $evalWf);
            $this->assertArrayHasKey('test_r2', $evalWf);
            $this->assertArrayHasKey('baselines', $evalWf);
            $this->assertCount(8, $evalWf['rows']);
            $this->assertArrayHasKey('pred_raw', $evalWf['rows'][0]);
            $this->assertArrayHasKey('pred_clipped', $evalWf['rows'][0]);

            $evalOneStep = $run([
                'command' => 'evaluate_test',
                'artifact_path' => $lrArtifact,
                'mode' => 'one-step-ahead',
            ]);
            $this->assertTrue($evalOneStep['ok']);
            $this->assertSame('one-step-ahead', $evalOneStep['mode']);

            // 4. Forecast (Empirical 95% CI, recursive 3 steps)
            $fc = $run([
                'command' => 'forecast',
                'rf_artifact_path' => $rfArtifact,
                'lr_artifact_path' => $lrArtifact,
                'horizon' => 3,
                'granularitas' => 'Bulanan',
            ]);
            $this->assertTrue($fc['ok']);
            $this->assertCount(3, $fc['rows']);
            $this->assertStringContainsString('Empirical Residual', $fc['ci_method']);
            foreach ($fc['rows'] as $row) {
                $this->assertGreaterThanOrEqual($row['bawah'], $row['rf']);
                $this->assertLessThanOrEqual($row['atas'], $row['rf']);
                $this->assertGreaterThanOrEqual(0, $row['bawah']);
            }

            // 5. Projection Scenarios 2026-2035 on 3 real clean CSV totals (replaces yearly ML model)
            $sc = $run([
                'command' => 'projection_scenarios',
                'series' => [
                    ['ym' => '2023', 'target' => 17159],
                    ['ym' => '2024', 'target' => 19984],
                    ['ym' => '2025', 'target' => 23440],
                ],
                'start_year' => 2026,
                'end_year' => 2035,
            ]);
            $this->assertTrue($sc['ok']);
            $this->assertCount(10, $sc['scenarios']);
            $byYear = [];
            foreach ($sc['scenarios'] as $row) {
                $byYear[$row['tahun']] = $row;
            }
            $this->assertSame(26475, $byYear[2026]['tren_berlanjut']);
            $this->assertSame(25952, $byYear[2026]['melambat']);
            $this->assertSame(23440, $byYear[2026]['stagnan']);
            $this->assertSame(39037, $byYear[2030]['tren_berlanjut']);
            $this->assertSame(31886, $byYear[2030]['melambat']);
            $this->assertSame(54740, $byYear[2035]['tren_berlanjut']);
            $this->assertSame(34653, $byYear[2035]['melambat']);
            $this->assertTrue($byYear[2031]['is_illustration']);
            $this->assertFalse($byYear[2030]['is_illustration']);

            // 6. Publication Eligibility Gate boundary rules (exact 20.0% & >20%)
            $passBoundary = PublishedForecastService::evaluateConfigurationGate(true, 20.0);
            $this->assertTrue($passBoundary['boleh_publikasi']);
            $this->assertEmpty($passBoundary['alasan_penolakan']);

            $failBaseline = PublishedForecastService::evaluateConfigurationGate(false, 15.58);
            $this->assertFalse($failBaseline['boleh_publikasi']);
            $this->assertSame(['Kalah dari Baseline Naive'], $failBaseline['alasan_penolakan']);

            $failBoth = PublishedForecastService::evaluateConfigurationGate(false, 21.97);
            $this->assertFalse($failBoth['boleh_publikasi']);
            $this->assertSame(['Kalah dari Baseline Naive', 'sMAPE TEST kosong atau di atas 20%'], $failBoth['alasan_penolakan']);
        } finally {
            @unlink($rfArtifact);
            @unlink($lrArtifact);
        }
    }
}
