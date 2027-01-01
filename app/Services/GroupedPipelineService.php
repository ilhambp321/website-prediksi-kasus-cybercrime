<?php

namespace App\Services;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\CybercrimeGroupedRecord;
use App\Models\DatasetVersion;
use App\Models\GroupedForecast;
use App\Models\PredictionBatch;
use App\Models\PredictionBatchItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class GroupedPipelineService
{
    public const DATASETS = [
        'V1' => [
            'kode' => 'DS-V1',
            'label' => 'Dataset 1 (V1) — Wilayah × Jenis Kejahatan × Jenis Kelamin',
            'short' => 'Dataset 1: Wilayah × Jenis Kejahatan',
            'dims' => ['Wilayah', 'Jenis_Kejahatan', 'Jenis_Kelamin_Korban'],
            'db_dims' => ['wilayah', 'jenis_kejahatan', 'jenis_kelamin_korban'],
            'train_file' => 'data training 70% cybercrime V1.csv',
            'test_file' => 'data testing 30% cybercrime V1.csv',
        ],
        'V2' => [
            'kode' => 'DS-V2',
            'label' => 'Dataset 2 (V2) — Platform × Jenis Kejahatan × Jenis Kelamin',
            'short' => 'Dataset 2: Platform × Jenis Kejahatan',
            'dims' => ['Platform', 'Jenis_Kejahatan', 'Jenis_Kelamin_Korban'],
            'db_dims' => ['platform', 'jenis_kejahatan', 'jenis_kelamin_korban'],
            'train_file' => 'data training 70% cybercrime V2.csv',
            'test_file' => 'data testing 30% cybercrime V2.csv',
        ],
        'V3' => [
            'kode' => 'DS-V3',
            'label' => 'Dataset 3 (V3) — Wilayah × Platform × Jenis Kelamin',
            'short' => 'Dataset 3: Wilayah × Platform',
            'dims' => ['Wilayah', 'Platform', 'Jenis_Kelamin_Korban'],
            'db_dims' => ['wilayah', 'platform', 'jenis_kelamin_korban'],
            'train_file' => 'data training 70% cybercrime V3.csv',
            'test_file' => 'data testing 30% cybercrime V3.csv',
        ],
    ];

    public const DATASET_SPLIT_OPTIONS = [
        'V1_train' => ['dataset' => 'V1', 'split' => 'train', 'label' => 'Dataset Training 70% V1', 'desc' => 'Wilayah × Jenis Kejahatan × JK'],
        'V1_test'  => ['dataset' => 'V1', 'split' => 'test',  'label' => 'Dataset Testing 30% V1',  'desc' => 'Wilayah × Jenis Kejahatan × JK'],
        'V2_train' => ['dataset' => 'V2', 'split' => 'train', 'label' => 'Dataset Training 70% V2', 'desc' => 'Platform × Jenis Kejahatan × JK'],
        'V2_test'  => ['dataset' => 'V2', 'split' => 'test',  'label' => 'Dataset Testing 30% V2',  'desc' => 'Platform × Jenis Kejahatan × JK'],
        'V3_train' => ['dataset' => 'V3', 'split' => 'train', 'label' => 'Dataset Training 70% V3', 'desc' => 'Wilayah × Platform × JK'],
        'V3_test'  => ['dataset' => 'V3', 'split' => 'test',  'label' => 'Dataset Testing 30% V3',  'desc' => 'Wilayah × Platform × JK'],
        'V1'       => ['dataset' => 'V1', 'split' => 'all',   'label' => 'Dataset Gabungan 100% V1 (Train + Test)', 'desc' => 'Wilayah × Jenis Kejahatan × JK'],
        'V2'       => ['dataset' => 'V2', 'split' => 'all',   'label' => 'Dataset Gabungan 100% V2 (Train + Test)', 'desc' => 'Platform × Jenis Kejahatan × JK'],
        'V3'       => ['dataset' => 'V3', 'split' => 'all',   'label' => 'Dataset Gabungan 100% V3 (Train + Test)', 'desc' => 'Wilayah × Platform × JK'],
    ];

    public const INDO_MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public const PROVINCE_COORDS = [
        'DKI Jakarta' => [-6.2088, 106.8456],
        'Jawa Barat' => [-6.9175, 107.6191],
        'Jawa Timur' => [-7.2575, 112.7521],
        'Jawa Tengah' => [-7.0051, 110.4381],
        'Sumatera Utara' => [3.5952, 98.6722],
        'Banten' => [-6.1200, 106.1503],
        'Sulawesi Selatan' => [-5.1477, 119.4327],
        'Kalimantan Timur' => [-0.5022, 117.1536],
        'Sumatera Selatan' => [-2.9761, 104.7754],
        'Bali' => [-8.4095, 115.1889],
        'Nusa Tenggara Barat' => [-8.5833, 116.1167],
        'Lampung' => [-5.4292, 105.2610],
        'DI Yogyakarta' => [-7.7956, 110.3695],
        'Riau' => [0.5071, 101.4478],
    ];

    public function buildProcessEnv(): array
    {
        $env = array_merge($_ENV, getenv() ?: []);
        foreach (['SystemRoot', 'SYSTEMROOT', 'WINDIR', 'COMSPEC', 'TEMP', 'TMP', 'PATH', 'Path', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $k) {
            $val = getenv($k);
            if ($val !== false && $val !== '') {
                $env[$k] = $val;
            }
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = $env['SystemRoot'] ?? ($env['SYSTEMROOT'] ?? 'C:\\Windows');
            $env['SYSTEMROOT'] = $env['SystemRoot'];
            $env['WINDIR'] = $env['WINDIR'] ?? $env['SystemRoot'];
            $env['COMSPEC'] = $env['COMSPEC'] ?? ($env['SystemRoot'] . '\\System32\\cmd.exe');
        }
        return $env;
    }

    public function runPythonCommand(array $payload, int $timeoutSeconds = 240): array
    {
        $process = new Process(
            ['python', base_path('ml/cybercrime_ml.py')],
            base_path(),
            $this->buildProcessEnv(),
            json_encode($payload),
            $timeoutSeconds
        );
        $process->run();

        $out = trim($process->getOutput());
        if (!$process->isSuccessful() || $out === '') {
            return [
                'ok' => false,
                'error' => trim($process->getErrorOutput()) ?: 'Eksekusi engine Python ML gagal.',
            ];
        }

        $decoded = json_decode($out, true);
        return is_array($decoded) ? $decoded : ['ok' => false, 'error' => 'Respons JSON engine Python ML tidak valid.'];
    }

    /**
     * Validasi header dan tipe data pasangan CSV Training (70%) & Testing (30%) untuk V1/V2/V3.
     */
    public function validateCsvPair(string $datasetCode, string $trainPath, string $testPath): array
    {
        if (!isset(self::DATASETS[$datasetCode])) {
            return ['ok' => false, 'error' => "Kode dataset tidak dikenal: {$datasetCode}."];
        }
        $spec = self::DATASETS[$datasetCode];
        $expectedCols = array_merge(['Tahun', 'Bulan', 'Minggu_Ke'], $spec['dims'], ['Total_Kasus', 'Jumlah_Kerugian_Rp']);

        $parseAndValidate = function (string $path, string $label) use ($expectedCols): array {
            if (!is_file($path) || !is_readable($path)) {
                return ['ok' => false, 'error' => "Berkas {$label} tidak dapat dibaca."];
            }
            $handle = fopen($path, 'r');
            if (!$handle) {
                return ['ok' => false, 'error' => "Gagal membuka {$label}."];
            }
            $header = fgetcsv($handle);
            if (!$header) {
                fclose($handle);
                return ['ok' => false, 'error' => "Berkas {$label} kosong atau tidak memiliki header CSV."];
            }
            $header = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h)), $header);
            if ($header !== $expectedCols) {
                fclose($handle);
                return [
                    'ok' => false,
                    'error' => "Struktur kolom {$label} tidak sesuai spesifikasi. Wajib: [" . implode(', ', $expectedCols) . "], ditemukan: [" . implode(', ', $header) . "].",
                ];
            }

            $rows = [];
            $rowIdx = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowIdx++;
                if (count($row) !== count($expectedCols)) {
                    fclose($handle);
                    return ['ok' => false, 'error' => "Jumlah kolom tidak konsisten pada {$label} baris ke-{$rowIdx}."];
                }
                $assoc = array_combine($expectedCols, array_map('trim', $row));
                foreach (['Tahun', 'Bulan', 'Minggu_Ke', 'Total_Kasus', 'Jumlah_Kerugian_Rp'] as $numCol) {
                    if (!is_numeric($assoc[$numCol]) || (float) $assoc[$numCol] < 0) {
                        fclose($handle);
                        return ['ok' => false, 'error' => "Nilai {$numCol} tidak valid/negatif pada {$label} baris ke-{$rowIdx}."];
                    }
                }
                $bulan = (int) $assoc['Bulan'];
                $minggu = (int) $assoc['Minggu_Ke'];
                if ($bulan < 1 || $bulan > 12 || $minggu < 1 || $minggu > 4) {
                    fclose($handle);
                    return ['ok' => false, 'error' => "Bulan (1-12) atau Minggu_Ke (1-4) di luar rentang pada {$label} baris ke-{$rowIdx}."];
                }
                $rows[] = $assoc;
            }
            fclose($handle);

            if (empty($rows)) {
                return ['ok' => false, 'error' => "Berkas {$label} tidak memiliki baris data."];
            }

            return ['ok' => true, 'rows' => $rows, 'header' => $expectedCols];
        };

        $tr = $parseAndValidate($trainPath, 'Training CSV');
        if (!$tr['ok']) {
            return $tr;
        }
        $te = $parseAndValidate($testPath, 'Testing CSV');
        if (!$te['ok']) {
            return $te;
        }

        // Cek non-overlap otomatis antara Train & Test
        $keyFields = array_merge(['Tahun', 'Bulan', 'Minggu_Ke'], $spec['dims']);
        $makeKey = fn (array $r) => implode('|', array_map(fn ($k) => $r[$k] ?? '', $keyFields));
        $trKeys = [];
        foreach ($tr['rows'] as $r) {
            $trKeys[$makeKey($r)] = true;
        }
        $overlapCount = 0;
        foreach ($te['rows'] as $r) {
            if (isset($trKeys[$makeKey($r)])) {
                $overlapCount++;
            }
        }

        return [
            'ok' => true,
            'expected_cols' => $expectedCols,
            'train_rows' => $tr['rows'],
            'test_rows' => $te['rows'],
            'overlap_count' => $overlapCount,
        ];
    }

    /**
     * Impor pasangan CSV V1/V2/V3 ke DB dan jadikan versi aktif untuk dataset_code tersebut.
     */
    public function importDatasetPair(
        string $datasetCode,
        string $trainPath,
        string $testPath,
        string $trainName,
        string $testName,
        string $uploader = 'hendra.admin',
        bool $copyToDummyDir = false
    ): array {
        $val = $this->validateCsvPair($datasetCode, $trainPath, $testPath);
        if (!$val['ok']) {
            return $val;
        }

        $spec = self::DATASETS[$datasetCode];
        if ($copyToDummyDir) {
            @copy($trainPath, database_path('seeders/data_dummy/' . $spec['train_file']));
            @copy($testPath, database_path('seeders/data_dummy/' . $spec['test_file']));
        }

        $nextSeq = (int) DatasetVersion::where('dataset_code', $datasetCode)->count() + 1;
        $versi = 'v' . $nextSeq . '.0-' . $datasetCode . '-' . now()->format('YmdHi');
        $kode = $spec['kode'] . '-' . now()->format('His');
        if ($nextSeq === 1 && !DatasetVersion::where('kode', $spec['kode'])->exists()) {
            $kode = $spec['kode'];
            $versi = 'v1.0-' . $datasetCode . '-2023_2025';
        }

        $nTrain = count($val['train_rows']);
        $nTest = count($val['test_rows']);
        $checksum = 'sha256:' . substr(hash_file('sha256', $trainPath), 0, 10) . '+' . substr(hash_file('sha256', $testPath), 0, 10);

        $dsv = DB::transaction(function () use ($datasetCode, $spec, $kode, $versi, $trainName, $testName, $trainPath, $testPath, $nTrain, $nTest, $uploader, $checksum, $val) {
            DatasetVersion::where('dataset_code', $datasetCode)->update([
                'aktif' => false,
                'status' => 'Arsip',
                'status_std' => 'Archived',
            ]);

            $dsv = DatasetVersion::create([
                'kode' => $kode,
                'dataset_code' => $datasetCode,
                'versi' => $versi,
                'nama_berkas' => $trainName . ' + ' . $testName,
                'train_filename' => $trainName,
                'test_filename' => $testName,
                'sumber' => 'Pasangan CSV Agregat Mingguan (70% Train / 30% Test)',
                'format_berkas' => 'CSV',
                'ukuran_bytes' => (@filesize($trainPath) ?: 0) + (@filesize($testPath) ?: 0),
                'jumlah_kolom' => count($val['expected_cols']),
                'dimensi_kolom' => $spec['dims'],
                'periode_mulai' => '2023-01-01',
                'periode_selesai' => '2025-12-31',
                'pengunggah' => $uploader,
                'waktu_unggah' => now(),
                'baris_raw' => $nTrain + $nTest,
                'baris_clean' => $nTrain + $nTest,
                'train_rows' => $nTrain,
                'test_rows' => $nTest,
                'overlap_count' => $val['overlap_count'],
                'status' => 'Disetujui',
                'status_std' => 'Approved/Official',
                'aktif' => true,
                'checksum' => $checksum,
                'skor_kualitas' => $val['overlap_count'] === 0 ? 100.0 : 95.0,
                'penyetuju' => $uploader,
                'waktu_setuju' => now(),
                'tanggal_berlaku' => now()->toDateString(),
                'agregat_terkait' => [$datasetCode . '-MINGGUAN-M1M4'],
                'model_terkait' => [$datasetCode . '-LR', $datasetCode . '-RF'],
                'catatan_sumber' => $spec['label'] . ' | Train: ' . number_format($nTrain) . ' baris | Test: ' . number_format($nTest) . ' baris | Overlap: ' . $val['overlap_count'],
            ]);

            $now = now()->toDateTimeString();
            $insertBatch = function (array $rows, string $splitType) use ($dsv, $datasetCode, $now) {
                $buf = [];
                foreach ($rows as $r) {
                    $buf[] = [
                        'dataset_version_id' => $dsv->id,
                        'dataset_code' => $datasetCode,
                        'split_type' => $splitType,
                        'tahun' => (int) $r['Tahun'],
                        'bulan' => (int) $r['Bulan'],
                        'minggu_ke' => (int) $r['Minggu_Ke'],
                        'wilayah' => $r['Wilayah'] ?? null,
                        'platform' => $r['Platform'] ?? null,
                        'jenis_kejahatan' => $r['Jenis_Kejahatan'] ?? null,
                        'jenis_kelamin_korban' => $r['Jenis_Kelamin_Korban'] ?? null,
                        'total_kasus' => (int) $r['Total_Kasus'],
                        'jumlah_kerugian_rp' => (int) round((float) $r['Jumlah_Kerugian_Rp']),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (count($buf) >= 1000) {
                        DB::table('cybercrime_grouped_records')->insert($buf);
                        $buf = [];
                    }
                }
                if (!empty($buf)) {
                    DB::table('cybercrime_grouped_records')->insert($buf);
                }
            };

            $insertBatch($val['train_rows'], 'train');
            $insertBatch($val['test_rows'], 'test');

            return $dsv;
        });

        // Simpan salinan pasangan CSV per dataset_version_id agar versi mana pun dapat dipilih ulang oleh Analis
        $versionDir = storage_path("app/dataset_versions/{$dsv->id}");
        if (!is_dir($versionDir)) {
            @mkdir($versionDir, 0775, true);
        }
        @copy($trainPath, $versionDir . DIRECTORY_SEPARATOR . 'train.csv');
        @copy($testPath, $versionDir . DIRECTORY_SEPARATOR . 'test.csv');

        Cache::flush();
        return ['ok' => true, 'dataset' => $dsv];
    }

    /**
     * Siapkan pasangan berkas CSV (train & test) untuk DatasetVersion tertentu yang diunggah Admin.
     */
    public function resolveDatasetPairFiles(DatasetVersion $dsv): array
    {
        $dsCode = $dsv->dataset_code;
        if (!isset(self::DATASETS[$dsCode])) {
            return ['ok' => false, 'error' => "Kode dataset tidak dikenal untuk versi {$dsv->versi}."];
        }

        $versionDir = storage_path("app/dataset_versions/{$dsv->id}");
        $trFile = $versionDir . DIRECTORY_SEPARATOR . 'train.csv';
        $teFile = $versionDir . DIRECTORY_SEPARATOR . 'test.csv';

        if (is_file($trFile) && is_file($teFile)) {
            return ['ok' => true, 'train_path' => $trFile, 'test_path' => $teFile];
        }

        $spec = self::DATASETS[$dsCode];
        $hasDbRows = DB::table('cybercrime_grouped_records')
            ->where('dataset_version_id', $dsv->id)
            ->exists();

        if ($hasDbRows) {
            if (!is_dir($versionDir)) {
                @mkdir($versionDir, 0775, true);
            }
            $cols = array_merge(['Tahun', 'Bulan', 'Minggu_Ke'], $spec['dims'], ['Total_Kasus', 'Jumlah_Kerugian_Rp']);
            $colMap = [
                'Tahun' => 'tahun',
                'Bulan' => 'bulan',
                'Minggu_Ke' => 'minggu_ke',
                'Wilayah' => 'wilayah',
                'Platform' => 'platform',
                'Jenis_Kejahatan' => 'jenis_kejahatan',
                'Jenis_Kelamin_Korban' => 'jenis_kelamin_korban',
                'Total_Kasus' => 'total_kasus',
                'Jumlah_Kerugian_Rp' => 'jumlah_kerugian_rp',
            ];

            foreach (['train' => $trFile, 'test' => $teFile] as $splitType => $destPath) {
                $fh = fopen($destPath, 'w');
                fputcsv($fh, $cols);
                DB::table('cybercrime_grouped_records')
                    ->where('dataset_version_id', $dsv->id)
                    ->where('split_type', $splitType)
                    ->orderBy('id')
                    ->chunk(2000, function ($rows) use ($fh, $cols, $colMap) {
                        foreach ($rows as $r) {
                            $line = [];
                            foreach ($cols as $c) {
                                $dbCol = $colMap[$c];
                                $line[] = $r->{$dbCol};
                            }
                            fputcsv($fh, $line);
                        }
                    });
                fclose($fh);
            }

            return ['ok' => true, 'train_path' => $trFile, 'test_path' => $teFile];
        }

        $fallbackTr = database_path('seeders/data_dummy/' . $spec['train_file']);
        $fallbackTe = database_path('seeders/data_dummy/' . $spec['test_file']);
        if (is_file($fallbackTr) && is_file($fallbackTe)) {
            return ['ok' => true, 'train_path' => $fallbackTr, 'test_path' => $fallbackTe];
        }

        return ['ok' => false, 'error' => "Berkas CSV untuk {$dsCode} ({$dsv->versi}) tidak ditemukan."];
    }

    /**
     * Latih ke-12 model (3 dataset × 2 target × 2 algoritma) & hasilkan proyeksi 2026–2035 (M1–M4).
     */
    public function trainAllModels(
        array $datasets = ['V1', 'V2', 'V3'],
        string $splitMode = 'csv',
        int $startYear = 2026,
        int $endYear = 2035,
        string $actor = 'rina.analis',
        bool $publishImmediately = false,
        array $datasetVersionIds = []
    ): array {
        $artifactDir = storage_path('app/ml_models');
        if (!is_dir($artifactDir)) {
            @mkdir($artifactDir, 0775, true);
        }

        $selectedVersions = [];
        $datasetFiles = [];
        foreach ($datasets as $dsCode) {
            if (!isset(self::DATASETS[$dsCode])) {
                continue;
            }
            $requestedId = !empty($datasetVersionIds[$dsCode]) ? (int) $datasetVersionIds[$dsCode] : null;
            $dsv = $requestedId
                ? DatasetVersion::where('id', $requestedId)->where('dataset_code', $dsCode)->first()
                : (DatasetVersion::where('dataset_code', $dsCode)->where('aktif', true)->orderByDesc('id')->first()
                    ?? DatasetVersion::where('dataset_code', $dsCode)->orderByDesc('id')->first());

            if ($dsv) {
                $resolved = $this->resolveDatasetPairFiles($dsv);
                if (empty($resolved['ok'])) {
                    return $resolved;
                }
                $selectedVersions[$dsCode] = $dsv;
                $datasetFiles[$dsCode] = [
                    'train_path' => $resolved['train_path'],
                    'test_path' => $resolved['test_path'],
                ];
            }
        }

        $res = $this->runPythonCommand([
            'command' => 'grouped_train_all',
            'dataset_dir' => database_path('seeders/data_dummy'),
            'dataset_files' => $datasetFiles,
            'artifact_dir' => $artifactDir,
            'datasets' => $datasets,
            'split_mode' => $splitMode,
            'start_year' => $startYear,
            'end_year' => $endYear,
            'n_estimators' => 60,
            'max_depth' => 16,
            'min_samples_leaf' => 3,
            'seed' => 42,
        ], 300);

        if (empty($res['ok'])) {
            return $res;
        }

        $batchId = 'BATCH-WOM-' . now()->format('YmdHis');
        $activeDs = collect($selectedVersions)->first()
            ?? DatasetVersion::where('aktif', true)->orderByDesc('id')->first();

        DB::transaction(function () use ($res, $datasets, $splitMode, $startYear, $endYear, $actor, $publishImmediately, $batchId, $activeDs, $selectedVersions) {
            // Nonaktifkan model lama untuk dataset yang dilatih ulang
            AnalystModel::whereIn('dataset_code', $datasets)->update(['status' => 'DIARSIPKAN']);

            $nowStr = now()->format('Y-m-d H:i');
            foreach ($res['models'] as $m) {
                $ds = $m['dataset_code'];
                $tgt = $m['target_metric'];
                $algo = $m['algorithm'];
                $tgtShort = $tgt === 'Jumlah_Kerugian_Rp' ? 'LOSS' : 'KASUS';
                $kode = "MDL-{$ds}-{$tgtShort}-{$algo}";
                $te = $m['period_test_metrics'] ?? $m['test_metrics'];
                $tr = $m['train_metrics'];
                $naive = $m['period_naive_metrics'] ?? $m['naive_metrics'];
                $smape = (float) ($te['smape'] ?? 0);
                $r2 = (float) ($te['r2'] ?? 0);
                $lampu = $smape <= 15.0 && $r2 >= 0.5 ? 'hijau' : ($smape <= 30.0 ? 'kuning' : 'merah');
                $dsVer = $selectedVersions[$ds] ?? null;

                AnalystModel::updateOrCreate(
                    ['kode' => $kode],
                    [
                        'jenis' => $m['algorithm_name'],
                        'versi' => 'v12-' . now()->format('Ymd'),
                        'dataset_sumber' => (self::DATASETS[$ds]['label'] ?? $ds) . ($dsVer ? " [{$dsVer->versi}]" : ''),
                        'dataset_code' => $ds,
                        'granularitas' => 'Mingguan (M1–M4)',
                        'target_metric' => $tgt,
                        'use_log1p' => (bool) $m['use_log1p'],
                        'status' => 'AKTIF',
                        'smape' => min(999.99, $smape),
                        'naive_smape' => min(999.99, (float) ($naive['smape'] ?? 0)),
                        'rmse' => round((float) ($te['rmse'] ?? 0), 2),
                        'mae' => round((float) ($te['mae'] ?? 0), 2),
                        'r2' => max(-99.99, min(1.0, round($r2, 2))),
                        'bias' => max(-999.99, min(999.99, round((float) ($te['bias'] ?? 0), 2))),
                        'overlap_checked' => true,
                        'overlap_count' => (int) ($m['overlap_count'] ?? 0),
                        'split_note' => $m['split_note'] ?? null,
                        'pelatih' => $actor,
                        'tanggal_latih' => $nowStr,
                        'seed' => 42,
                        'fitur' => implode(', ', array_merge(['Tahun', 'Bulan', 'Minggu_Ke', 'time_index', 'sin_cos_Bulan'], self::DATASETS[$ds]['dims'] ?? [])),
                        'params' => $algo === 'RF'
                            ? 'n_estimators=60, max_depth=16, min_samples_leaf=3' . ($m['use_log1p'] ? ', target=log1p' : '')
                            : 'LinearRegression(OLS), StandardScaler + OneHotEncoder, clip>=0' . ($m['use_log1p'] ? ', target=log1p' : ''),
                        'model_artifact_path' => $m['artifact_path'] ?? null,
                        'training_metrics_json' => [
                            'train' => $tr,
                            'test_row_level' => $m['test_metrics'] ?? [],
                            'test_period_level' => $m['period_test_metrics'] ?? [],
                            'naive_period_level' => $m['period_naive_metrics'] ?? [],
                            'beats_naive' => (bool) ($m['beats_naive_period'] ?? false),
                            'extrapolation_warning' => $m['extrapolation_warning'] ?? '',
                            'n_train' => $m['n_train'] ?? 0,
                            'n_test' => $m['n_test'] ?? 0,
                            'split_mode' => $splitMode,
                            'dataset_version_id' => $dsVer?->id,
                            'dataset_versi' => $dsVer?->versi,
                        ],
                        'usia_hari' => 0,
                        'lampu' => $lampu,
                    ]
                );
            }

            if ($publishImmediately) {
                PredictionBatch::where('publication_status', 'Published')->update(['publication_status' => 'Archived']);
            }

            $selectedVersionMeta = [];
            foreach ($selectedVersions as $dsCode => $ver) {
                $selectedVersionMeta[$dsCode] = [
                    'id' => $ver->id,
                    'versi' => $ver->versi,
                    'train_filename' => $ver->train_filename,
                    'test_filename' => $ver->test_filename,
                    'train_rows' => $ver->train_rows,
                    'test_rows' => $ver->test_rows,
                    'pengunggah' => $ver->pengunggah,
                ];
            }
            $datasetVersiSummary = !empty($selectedVersions)
                ? collect($selectedVersions)->map(fn ($v, $k) => "{$k}: {$v->versi}")->implode(' | ')
                : ($activeDs?->versi ?? 'v1.0-2023_2025');

            $batch = PredictionBatch::create([
                'batch_id' => $batchId,
                'dataset_version_id' => $activeDs?->id,
                'dataset_kode' => implode('+', $datasets),
                'dataset_versi' => $datasetVersiSummary,
                'feature_set_id' => 'FTR-GROUPED-V1V2V3',
                'split_manifest_id' => $splitMode === 'chronological' ? 'SPLIT-CHRONO-70-30' : 'SPLIT-CSV-70-30',
                'status' => 'completed',
                'publication_status' => $publishImmediately ? 'Published' : 'Draft',
                'start_year' => $startYear,
                'weekly_horizon_months' => 12,
                'monthly_horizon' => 12,
                'yearly_horizon' => ($endYear - $startYear + 1),
                'ringkasan_temuan' => 'Pelatihan 12 model (Dataset V1, V2, V3 × Target Total_Kasus & Jumlah_Kerugian_Rp × Linear Regression & Random Forest) selesai. Setiap dataset dimodelkan secara terpisah; hasil 2026–2035 berlabel Proyeksi / Skenario.',
                'keterbatasan' => 'Data historis 2023–2025 dibagi acak per minggu dalam CSV; proyeksi jangka panjang 2026–2035 tidak dapat diuji out-of-sample. Random Forest cenderung datar pada tahun mendatang; Linear Regression dibatasi >= 0.',
                'created_by' => $actor,
                'published_by' => $publishImmediately ? $actor : null,
                'published_at' => $publishImmediately ? now() : null,
                'summary_json' => [
                    'datasets' => $datasets,
                    'dataset_versions' => $selectedVersionMeta,
                    'split_mode' => $splitMode,
                    'model_count' => count($res['models']),
                    'dataset_summaries' => $res['dataset_summaries'] ?? [],
                ],
            ]);

            $nowTs = now()->toDateTimeString();
            $buf = [];
            foreach ($res['weekly_forecasts'] as $wf) {
                $buf[] = [
                    'batch_id' => $batchId,
                    'dataset_code' => $wf['dataset_code'],
                    'algorithm' => $wf['algorithm'],
                    'dimension_type' => 'ALL',
                    'dimension_value' => 'ALL',
                    'tahun' => (int) $wf['tahun'],
                    'bulan' => (int) $wf['bulan'],
                    'minggu_ke' => (int) $wf['minggu_ke'],
                    'jumlah_hari' => (int) $wf['jumlah_hari'],
                    'pred_kasus' => (float) $wf['pred_kasus'],
                    'pred_kerugian_rp' => (float) $wf['pred_kerugian_rp'],
                    'tingkat_keandalan' => $wf['tingkat_keandalan'],
                    'boleh_publikasi' => true,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];
                if (count($buf) >= 500) {
                    DB::table('grouped_forecasts')->insert($buf);
                    $buf = [];
                }
            }
            if (!empty($buf)) {
                DB::table('grouped_forecasts')->insert($buf);
            }

            AuditLog::record(
                $actor,
                'Analis',
                'TRAIN_12_GROUPED_MODELS',
                $batchId,
                '-',
                'Melatih ' . count($res['models']) . ' model (' . implode(', ', $datasets) . ') dengan horizon proyeksi ' . $startYear . '–' . $endYear
            );
        });

        Cache::flush();
        return ['ok' => true, 'batch_id' => $batchId, 'models' => $res['models'], 'dataset_summaries' => $res['dataset_summaries']];
    }

    public function getLatestBatch(?string $statusFilter = null): ?PredictionBatch
    {
        $cacheKey = 'latest_batch_v1_' . ($statusFilter ?: 'any');
        return Cache::remember($cacheKey, 300, function () use ($statusFilter) {
            $q = PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id');
            if ($statusFilter) {
                $q->where('publication_status', $statusFilter);
            }
            return $q->first() ?? PredictionBatch::orderByDesc('id')->first();
        });
    }

    /**
     * Daftar opsi dataset berdasarkan berkas CSV aktual di folder database/seeders/data_dummy/.
     */
    public function getDummyDatasetSplitOptions(): array
    {
        return Cache::remember('dummy_dataset_split_options_v1', 300, function () {
            $dummyDir = database_path('seeders/data_dummy');
            $files = is_dir($dummyDir) ? glob($dummyDir . DIRECTORY_SEPARATOR . '*.csv') : [];
            $filesByName = [];
            foreach ($files ?: [] as $fullPath) {
                $name = basename($fullPath);
                $filesByName[strtolower($name)] = [
                    'name' => $name,
                    'size' => @filesize($fullPath) ?: 0,
                ];
            }

            $options = [];
            foreach (self::DATASETS as $dsCode => $spec) {
                $dimText = implode(' × ', $spec['dims']);

                // Cari file training & testing yang sesuai di seeders/data_dummy
                $trName = $spec['train_file'];
                $teName = $spec['test_file'];
                $trEntry = $filesByName[strtolower($trName)] ?? null;
                $teEntry = $filesByName[strtolower($teName)] ?? null;

                if (!$trEntry || !$teEntry) {
                    foreach ($filesByName as $entry) {
                        $lower = strtolower($entry['name']);
                        if (!str_contains($lower, strtolower($dsCode))) {
                            continue;
                        }
                        if (!$trEntry && str_contains($lower, 'train')) {
                            $trEntry = $entry;
                        } elseif (!$teEntry && str_contains($lower, 'test')) {
                            $teEntry = $entry;
                        }
                    }
                }

                if ($trEntry) {
                    $options["{$dsCode}_train"] = [
                        'key' => "{$dsCode}_train",
                        'dataset' => $dsCode,
                        'split' => 'train',
                        'filename' => $trEntry['name'],
                        'label' => $trEntry['name'],
                        'desc' => "{$dsCode} • Train 70% ({$dimText})",
                    ];
                }
                if ($teEntry) {
                    $options["{$dsCode}_test"] = [
                        'key' => "{$dsCode}_test",
                        'dataset' => $dsCode,
                        'split' => 'test',
                        'filename' => $teEntry['name'],
                        'label' => $teEntry['name'],
                        'desc' => "{$dsCode} • Test 30% ({$dimText})",
                    ];
                }
                if ($trEntry || $teEntry) {
                    $combinedName = trim(($trEntry['name'] ?? '') . ($trEntry && $teEntry ? ' + ' : '') . ($teEntry['name'] ?? ''));
                    $options[$dsCode] = [
                        'key' => $dsCode,
                        'dataset' => $dsCode,
                        'split' => 'all',
                        'filename' => $combinedName,
                        'label' => "Gabungan 100% {$dsCode} (Train + Test)",
                        'desc' => "{$dsCode} • {$dimText}",
                    ];
                }
            }

            if (empty($options)) {
                foreach (self::DATASET_SPLIT_OPTIONS as $k => $v) {
                    $options[$k] = array_merge($v, ['key' => $k, 'filename' => $v['label']]);
                }
            }

            return $options;
        });
    }

    public function getFilterOptions(string $datasetCode = 'V1'): array
    {
        $datasetCode = isset(self::DATASETS[$datasetCode]) ? $datasetCode : 'V1';
        $dims = self::DATASETS[$datasetCode]['db_dims'];

        return Cache::remember("grouped_filters_{$datasetCode}", 300, function () use ($datasetCode, $dims) {
            $opts = [
                'wilayah' => [],
                'platform' => [],
                'jenis_kejahatan' => [],
                'jenis_kelamin_korban' => [],
            ];
            foreach ($dims as $col) {
                $opts[$col] = DB::table('cybercrime_grouped_records')
                    ->where('dataset_code', $datasetCode)
                    ->whereNotNull($col)
                    ->distinct()
                    ->orderBy($col)
                    ->pluck($col)
                    ->all();
            }
            return $opts;
        });
    }

    /**
     * Hitung proporsi jumlah baris & total baris untuk split (train 70% / test 30% / all 100%).
     */
    public function getSplitRatioInfo(string $datasetCode, string $splitType = 'all', array $activeFilters = []): array
    {
        $datasetCode = isset(self::DATASETS[$datasetCode]) ? $datasetCode : 'V1';
        $splitType = in_array($splitType, ['train', 'test', 'all'], true) ? $splitType : 'all';
        ksort($activeFilters);
        $cacheKey = "split_ratio_v1_{$datasetCode}_{$splitType}_" . md5(json_encode($activeFilters));

        return Cache::remember($cacheKey, 600, function () use ($datasetCode, $splitType, $activeFilters) {
            $colMap = [
                'Wilayah' => 'wilayah',
                'Platform' => 'platform',
                'Jenis_Kejahatan' => 'jenis_kejahatan',
                'Jenis_Kelamin_Korban' => 'jenis_kelamin_korban',
            ];

            $q = DB::table('cybercrime_grouped_records')->where('dataset_code', $datasetCode);
            foreach ($activeFilters as $dimKey => $val) {
                if (isset($colMap[$dimKey]) && $val && $val !== 'Semua') {
                    $q->where($colMap[$dimKey], $val);
                }
            }
            $counts = $q->selectRaw('split_type, COUNT(*) as cnt')->groupBy('split_type')->pluck('cnt', 'split_type');
            $trainRows = (int) ($counts['train'] ?? 0);
            $testRows = (int) ($counts['test'] ?? 0);
            $totalRows = $trainRows + $testRows;

            if ($totalRows === 0 && !empty($activeFilters)) {
                $counts = DB::table('cybercrime_grouped_records')
                    ->where('dataset_code', $datasetCode)
                    ->selectRaw('split_type, COUNT(*) as cnt')
                    ->groupBy('split_type')
                    ->pluck('cnt', 'split_type');
                $trainRows = (int) ($counts['train'] ?? 0);
                $testRows = (int) ($counts['test'] ?? 0);
                $totalRows = $trainRows + $testRows;
            }

            if ($splitType === 'all') {
                return ['split' => 'all', 'ratio' => 1.0, 'rows' => $totalRows, 'total_rows' => $totalRows];
            }

            if ($totalRows === 0) {
                $ratio = $splitType === 'train' ? 0.70 : 0.30;
                return ['split' => $splitType, 'ratio' => $ratio, 'rows' => 0, 'total_rows' => 0];
            }

            $selectedRows = $splitType === 'train' ? $trainRows : $testRows;
            return [
                'split' => $splitType,
                'ratio' => $selectedRows / $totalRows,
                'rows' => $selectedRows,
                'total_rows' => $totalRows,
            ];
        });
    }

    /**
     * Ambil proyeksi mingguan M1–M4, agregat bulanan (jumlah M1–M4), & proyeksi tahunan 2026–2035.
     */
    public function getForecastData(
        string $datasetCode = 'V1',
        array $filters = [],
        ?string $batchId = null,
        int $startYear = 2026,
        int $endYear = 2035,
        bool $publishedOnly = false,
        string $splitType = 'all'
    ): array {
        $datasetCode = isset(self::DATASETS[$datasetCode]) ? $datasetCode : 'V1';
        $splitType = in_array($splitType, ['train', 'test', 'all'], true) ? $splitType : 'all';
        if (!$batchId) {
            $batch = $publishedOnly ? $this->getLatestBatch('Published') : $this->getLatestBatch();
            $batchId = $batch?->batch_id;
        }
        if (!$batchId) {
            return [
                'weekly' => [],
                'monthly' => [],
                'yearly' => [],
                'is_filtered' => false,
                'batch_id' => null,
                'split_type' => $splitType,
                'split_ratio' => $splitType === 'train' ? 0.70 : ($splitType === 'test' ? 0.30 : 1.0),
                'split_rows' => 0,
            ];
        }

        // Petakan filter aktif sesuai dimensi dataset ini
        $allowedDims = self::DATASETS[$datasetCode]['dims'];
        $activeFilters = [];
        $map = [
            'Wilayah' => $filters['wilayah'] ?? null,
            'Platform' => $filters['platform'] ?? null,
            'Jenis_Kejahatan' => $filters['jenis_kejahatan'] ?? null,
            'Jenis_Kelamin_Korban' => $filters['jenis_kelamin_korban'] ?? null,
        ];
        foreach ($allowedDims as $dimKey) {
            $val = $map[$dimKey] ?? null;
            if ($val && $val !== 'Semua') {
                $activeFilters[$dimKey] = $val;
            }
        }

        $lrRows = [];
        $rfRows = [];

        if (empty($activeFilters)) {
            $rows = Cache::remember(
                "grouped_fc_all_{$batchId}_{$datasetCode}_{$startYear}_{$endYear}",
                600,
                fn () => DB::table('grouped_forecasts')
                    ->where('batch_id', $batchId)
                    ->where('dataset_code', $datasetCode)
                    ->where('dimension_type', 'ALL')
                    ->whereBetween('tahun', [$startYear, $endYear])
                    ->orderBy('tahun')
                    ->orderBy('bulan')
                    ->orderBy('minggu_ke')
                    ->get()
            );

            foreach ($rows as $r) {
                $k = sprintf('%04d-%02d-M%d', $r->tahun, $r->bulan, $r->minggu_ke);
                $item = [
                    'tahun' => (int) $r->tahun,
                    'bulan' => (int) $r->bulan,
                    'bulan_nama' => self::INDO_MONTHS[(int) $r->bulan] ?? (string) $r->bulan,
                    'minggu_ke' => (int) $r->minggu_ke,
                    'jumlah_hari' => (int) $r->jumlah_hari,
                    'pred_kasus' => (float) $r->pred_kasus,
                    'pred_kerugian_rp' => (float) $r->pred_kerugian_rp,
                ];
                if ($r->algorithm === 'LR') {
                    $lrRows[$k] = $item;
                } else {
                    $rfRows[$k] = $item;
                }
            }
        } else {
            ksort($activeFilters);
            $cacheKey = 'slice_full_' . $batchId . '_' . $datasetCode . '_' . md5(json_encode($activeFilters));
            $res = Cache::remember($cacheKey, 600, function () use ($datasetCode, $activeFilters) {
                return $this->runPythonCommand([
                    'command' => 'grouped_predict_slice',
                    'artifact_dir' => storage_path('app/ml_models'),
                    'dataset_code' => $datasetCode,
                    'filters' => $activeFilters,
                    'start_year' => 2026,
                    'end_year' => 2035,
                ], 120);
            });

            foreach ($res['rows'] ?? [] as $r) {
                $yr = (int) $r['tahun'];
                if ($yr < $startYear || $yr > $endYear) {
                    continue;
                }
                $k = sprintf('%04d-%02d-M%d', $yr, $r['bulan'], $r['minggu_ke']);
                $item = [
                    'tahun' => $yr,
                    'bulan' => (int) $r['bulan'],
                    'bulan_nama' => self::INDO_MONTHS[(int) $r['bulan']] ?? (string) $r['bulan'],
                    'minggu_ke' => (int) $r['minggu_ke'],
                    'jumlah_hari' => (int) $r['jumlah_hari'],
                    'pred_kasus' => (float) $r['pred_kasus'],
                    'pred_kerugian_rp' => (float) $r['pred_kerugian_rp'],
                ];
                if ($r['algorithm'] === 'LR') {
                    $lrRows[$k] = $item;
                } else {
                    $rfRows[$k] = $item;
                }
            }
        }

        $splitInfo = $this->getSplitRatioInfo($datasetCode, $splitType, $activeFilters);
        $splitRatio = $splitInfo['ratio'];

        // Gabungkan LR & RF per (Tahun, Bulan, Minggu_Ke)
        $allKeys = array_unique(array_merge(array_keys($lrRows), array_keys($rfRows)));
        sort($allKeys);

        $weekly = [];
        $monthlyMap = [];
        $yearlyMap = [];

        foreach ($allKeys as $k) {
            $lr = $lrRows[$k] ?? null;
            $rf = $rfRows[$k] ?? null;
            $ref = $lr ?? $rf;
            $yr = $ref['tahun'];
            $mo = $ref['bulan'];
            $mg = $ref['minggu_ke'];

            $lrKasus = round((float) ($lr['pred_kasus'] ?? 0) * $splitRatio);
            $rfKasus = round((float) ($rf['pred_kasus'] ?? 0) * $splitRatio);
            $lrLoss = round((float) ($lr['pred_kerugian_rp'] ?? 0) * $splitRatio);
            $rfLoss = round((float) ($rf['pred_kerugian_rp'] ?? 0) * $splitRatio);

            $weekly[] = [
                'periode_key' => $k,
                'tahun' => $yr,
                'bulan' => $mo,
                'bulan_nama' => $ref['bulan_nama'],
                'minggu_ke' => $mg,
                'label_minggu' => 'Minggu ' . $mg,
                'jumlah_hari' => $ref['jumlah_hari'],
                'lr_kasus' => $lrKasus,
                'rf_kasus' => $rfKasus,
                'lr_kerugian_rp' => $lrLoss,
                'rf_kerugian_rp' => $rfLoss,
                'label_status' => 'Proyeksi / Skenario',
            ];

            $mKey = sprintf('%04d-%02d', $yr, $mo);
            if (!isset($monthlyMap[$mKey])) {
                $monthlyMap[$mKey] = [
                    'periode_key' => $mKey,
                    'tahun' => $yr,
                    'bulan' => $mo,
                    'bulan_nama' => $ref['bulan_nama'],
                    'jumlah_minggu' => 0,
                    'lr_kasus' => 0,
                    'rf_kasus' => 0,
                    'lr_kerugian_rp' => 0,
                    'rf_kerugian_rp' => 0,
                    'label_status' => 'Proyeksi / Skenario (Penjumlahan M1–M4)',
                ];
            }
            $monthlyMap[$mKey]['jumlah_minggu']++;
            $monthlyMap[$mKey]['lr_kasus'] += $lrKasus;
            $monthlyMap[$mKey]['rf_kasus'] += $rfKasus;
            $monthlyMap[$mKey]['lr_kerugian_rp'] += $lrLoss;
            $monthlyMap[$mKey]['rf_kerugian_rp'] += $rfLoss;

            if (!isset($yearlyMap[$yr])) {
                $yearlyMap[$yr] = [
                    'tahun' => $yr,
                    'lr_kasus' => 0,
                    'rf_kasus' => 0,
                    'lr_kerugian_rp' => 0,
                    'rf_kerugian_rp' => 0,
                    'label_status' => 'Proyeksi / Skenario',
                ];
            }
            $yearlyMap[$yr]['lr_kasus'] += $lrKasus;
            $yearlyMap[$yr]['rf_kasus'] += $rfKasus;
            $yearlyMap[$yr]['lr_kerugian_rp'] += $lrLoss;
            $yearlyMap[$yr]['rf_kerugian_rp'] += $rfLoss;
        }

        return [
            'batch_id' => $batchId,
            'dataset_code' => $datasetCode,
            'split_type' => $splitType,
            'split_ratio' => $splitRatio,
            'split_rows' => $splitInfo['rows'],
            'split_total_rows' => $splitInfo['total_rows'],
            'is_filtered' => !empty($activeFilters),
            'active_filters' => $activeFilters,
            'weekly' => $weekly,
            'monthly' => array_values($monthlyMap),
            'yearly' => array_values($yearlyMap),
        ];
    }

    /**
     * Ringkasan cepat (jumlah baris train/test, total kasus & kerugian) untuk dashboard.
     */
    public function getDatasetSummaryStats(string $datasetCode = 'V1'): array
    {
        $datasetCode = isset(self::DATASETS[$datasetCode]) ? $datasetCode : 'V1';

        return Cache::remember("grouped_summary_v1_{$datasetCode}", 600, function () use ($datasetCode) {
            $splitStats = DB::table('cybercrime_grouped_records')
                ->where('dataset_code', $datasetCode)
                ->selectRaw('split_type, COUNT(*) as rows_cnt, COALESCE(SUM(total_kasus), 0) as kasus, COALESCE(SUM(jumlah_kerugian_rp), 0) as kerugian')
                ->groupBy('split_type')
                ->get()
                ->keyBy('split_type');

            return [
                'dataset_code' => $datasetCode,
                'split_stats' => $splitStats,
                'total_rows' => (int) $splitStats->sum('rows_cnt'),
                'total_kasus' => (int) $splitStats->sum('kasus'),
                'total_kerugian' => (int) $splitStats->sum('kerugian'),
            ];
        });
    }

    /**
     * Ringkasan historis 2023–2025 untuk SATU dataset terpisah (TIDAK pernah menjumlahkan V1+V2+V3).
     */
    public function getHistoricalStats(string $datasetCode = 'V1', array $filters = []): array
    {
        $datasetCode = isset(self::DATASETS[$datasetCode]) ? $datasetCode : 'V1';
        $dims = self::DATASETS[$datasetCode]['db_dims'];

        $normFilters = [];
        if (!empty($filters['split_type']) && in_array($filters['split_type'], ['train', 'test'], true)) {
            $normFilters['split_type'] = $filters['split_type'];
        }
        if (!empty($filters['tahun']) && $filters['tahun'] !== 'Semua') {
            $normFilters['tahun'] = (int) $filters['tahun'];
        }
        foreach ($dims as $col) {
            if (!empty($filters[$col]) && $filters[$col] !== 'Semua') {
                $normFilters[$col] = (string) $filters[$col];
            }
        }
        ksort($normFilters);
        $cacheKey = "grouped_hist_v1_{$datasetCode}_" . md5(json_encode($normFilters));

        return Cache::remember($cacheKey, 600, function () use ($datasetCode, $dims, $normFilters) {
            $baseQuery = function () use ($datasetCode, $dims, $normFilters) {
                $q = DB::table('cybercrime_grouped_records')->where('dataset_code', $datasetCode);
                if (!empty($normFilters['split_type'])) {
                    $q->where('split_type', $normFilters['split_type']);
                }
                if (!empty($normFilters['tahun'])) {
                    $q->where('tahun', $normFilters['tahun']);
                }
                foreach ($dims as $col) {
                    if (!empty($normFilters[$col])) {
                        $q->where($col, $normFilters[$col]);
                    }
                }
                return $q;
            };

            $splitStats = Cache::remember("grouped_split_stats_v1_{$datasetCode}", 600, function () use ($datasetCode) {
                return DB::table('cybercrime_grouped_records')
                    ->where('dataset_code', $datasetCode)
                    ->selectRaw('split_type, COUNT(*) as rows_cnt, COALESCE(SUM(total_kasus), 0) as kasus, COALESCE(SUM(jumlah_kerugian_rp), 0) as kerugian')
                    ->groupBy('split_type')
                    ->get()
                    ->keyBy('split_type');
            });

            $monthly = $baseQuery()
                ->selectRaw('tahun, bulan, COUNT(*) as rows_cnt, COALESCE(SUM(total_kasus), 0) as kasus, COALESCE(SUM(jumlah_kerugian_rp), 0) as kerugian')
                ->groupBy('tahun', 'bulan')
                ->orderBy('tahun')
                ->orderBy('bulan')
                ->get();

            $yearlyMap = [];
            $totalRows = 0;
            $totalKasus = 0;
            $totalKerugian = 0;
            foreach ($monthly as $m) {
                $yr = (int) $m->tahun;
                if (!isset($yearlyMap[$yr])) {
                    $yearlyMap[$yr] = (object) ['tahun' => $yr, 'kasus' => 0, 'kerugian' => 0];
                }
                $yearlyMap[$yr]->kasus += (int) $m->kasus;
                $yearlyMap[$yr]->kerugian += (int) $m->kerugian;
                $totalRows += (int) $m->rows_cnt;
                $totalKasus += (int) $m->kasus;
                $totalKerugian += (int) $m->kerugian;
            }
            $yearly = collect(array_values($yearlyMap));

            $byDim = [];
            foreach ($dims as $col) {
                $byDim[$col] = $baseQuery()
                    ->selectRaw("{$col} as label, COALESCE(SUM(total_kasus), 0) as kasus, COALESCE(SUM(jumlah_kerugian_rp), 0) as kerugian")
                    ->groupBy($col)
                    ->orderByDesc('kasus')
                    ->get();
            }

            $mapPoints = [];
            if (in_array('wilayah', $dims, true)) {
                $totalK = max(1, $totalKasus);
                foreach ($byDim['wilayah'] ?? [] as $r) {
                    [$lat, $lng] = self::PROVINCE_COORDS[$r->label] ?? [-2.5489, 118.0149];
                    $pct = round(((int) $r->kasus / $totalK) * 100, 1);
                    $mapPoints[] = [
                        'wilayah' => $r->label,
                        'total' => (int) $r->kasus,
                        'pct' => $pct,
                        'kerugian_rp' => (int) $r->kerugian,
                        'kerugian_miliar' => round(((float) $r->kerugian) / 1e9, 2),
                        'lat' => $lat,
                        'lng' => $lng,
                        'level' => $pct >= 10.0 ? 'Tinggi' : ($pct >= 5.0 ? 'Sedang' : 'Rendah'),
                    ];
                }
            }

            return [
                'dataset_code' => $datasetCode,
                'total_rows' => $totalRows,
                'total_kasus' => $totalKasus,
                'total_kerugian' => $totalKerugian,
                'split_stats' => $splitStats,
                'yearly' => $yearly,
                'monthly' => $monthly,
                'by_dim' => $byDim,
                'map_points' => $mapPoints,
            ];
        });
    }
}
