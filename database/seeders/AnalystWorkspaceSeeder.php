<?php

namespace Database\Seeders;

use App\Models\AnalystEditLock;
use App\Models\AnalystFeatureConfig;
use App\Models\AnalystModel;
use App\Models\AnalystPrediction;
use App\Models\AnalystTechnicalReport;
use App\Models\AnalystWorkNote;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\ExecutiveDirective;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnalystWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $dsId = $dataset?->id;
        $lastDecCount = 1950;
        if ($dsId) {
            $dec = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $dsId)
                ->whereBetween('tanggal_lapor', ['2025-12-01', '2025-12-31'])
                ->count();
            if ($dec > 0) {
                $lastDecCount = $dec;
            }
        }

        // 4 Konfigurasi Model (LR/RF Mingguan + LR/RF Bulanan Eksperimental) dengan Gerbang Baseline Naive
        AnalystModel::updateOrCreate(['kode' => 'MDL-LR-MGG-01'], [
            'jenis' => 'Linear Regression',
            'versi' => 'v3.2-Mingguan',
            'dataset_sumber' => 'TS-Mingguan-' . ($dataset?->versi ?? 'v3.2'),
            'granularitas' => 'Mingguan',
            'status' => 'AKTIF',
            'smape' => 7.91,
            'rmse' => 42.10,
            'mae' => 33.60,
            'r2' => 0.11,
            'bias' => 0.8,
            'pelatih' => 'rina.analis',
            'tanggal_latih' => '04 Des 2026, 15:25 WIB',
            'seed' => 42,
            'fitur' => 'Tren, ISO Week, Kalender Admin, Flag Celah, Lag(1,2,3,4), Rolling(4)',
            'params' => 'OLS (fit_intercept=True) + StandardScaler(fit_train_only)',
            'usia_hari' => 2,
            'lampu' => 'HIJAU',
        ]);

        AnalystModel::updateOrCreate(['kode' => 'MDL-RF-MGG-01'], [
            'jenis' => 'Random Forest Regressor',
            'versi' => 'v3.2-Mingguan',
            'dataset_sumber' => 'TS-Mingguan-' . ($dataset?->versi ?? 'v3.2'),
            'granularitas' => 'Mingguan',
            'status' => 'DRAFT',
            'smape' => 15.53,
            'rmse' => 76.20,
            'mae' => 62.40,
            'r2' => -1.85,
            'bias' => -12.4,
            'pelatih' => 'rina.analis',
            'tanggal_latih' => '04 Des 2026, 15:28 WIB',
            'seed' => 42,
            'fitur' => 'Tren, ISO Week, Kalender Admin, Flag Celah, Lag(1,2,3,4), Rolling(4)',
            'params' => 'n_estimators=200, max_depth=8, random_state=42',
            'usia_hari' => 2,
            'lampu' => 'MERAH',
        ]);

        AnalystModel::updateOrCreate(['kode' => 'MDL-LR-04'], [
            'jenis' => 'Linear Regression',
            'versi' => 'v3.2-Bulanan (Eksperimental)',
            'dataset_sumber' => 'TS-Bulanan-' . ($dataset?->versi ?? 'v3.2'),
            'granularitas' => 'Bulanan',
            'status' => 'DRAFT',
            'smape' => 9.69,
            'rmse' => 221.40,
            'mae' => 185.20,
            'r2' => -0.87,
            'bias' => -4.1,
            'pelatih' => 'rina.analis',
            'tanggal_latih' => '04 Des 2026, 15:30 WIB',
            'seed' => 42,
            'fitur' => 'Tren, Indeks Bulan, Kalender Admin, Lag(1,2,3), Rolling(3)',
            'params' => 'OLS (fit_intercept=True) + StandardScaler(fit_train_only)',
            'usia_hari' => 2,
            'lampu' => 'MERAH',
        ]);

        AnalystModel::updateOrCreate(['kode' => 'MDL-RF-04'], [
            'jenis' => 'Random Forest Regressor',
            'versi' => 'v3.2-Bulanan (Eksperimental)',
            'dataset_sumber' => 'TS-Bulanan-' . ($dataset?->versi ?? 'v3.2'),
            'granularitas' => 'Bulanan',
            'status' => 'DRAFT',
            'smape' => 23.02,
            'rmse' => 451.80,
            'mae' => 412.60,
            'r2' => -5.93,
            'bias' => -20.1,
            'pelatih' => 'rina.analis',
            'tanggal_latih' => '04 Des 2026, 15:32 WIB',
            'seed' => 42,
            'fitur' => 'Tren, Indeks Bulan, Kalender Admin, Lag(1,2,3), Rolling(3)',
            'params' => 'n_estimators=200, max_depth=8, random_state=42',
            'usia_hari' => 2,
            'lampu' => 'MERAH',
        ]);

        // Retire old archive MDL-RF-03 if leftover
        AnalystModel::where('kode', 'MDL-RF-03')->delete();

        $buildRow = function (string $periode, float $multRf, float $multLr) use ($lastDecCount) {
            $rf = (int) round($lastDecCount * $multRf);
            $lr = (int) round($lastDecCount * $multLr);
            return [
                'periode' => $periode,
                'lr' => $lr,
                'rf' => $rf,
                'bawah' => max(0, (int) round($lr * 0.90)),
                'atas' => (int) round($lr * 1.10),
                'selisih' => abs($lr - $rf),
                'dipotong_nol' => false,
            ];
        };

        AnalystPrediction::updateOrCreate(['kode' => 'PRD-2026-02'], [
            'judul' => 'Proyeksi Kasus Cybercrime Nasional 3 Bulan Q1 2026 (Eksperimental)',
            'versi' => 'v1.2',
            'status' => 'DRAFT',
            'sumber_data' => 'TS-Bulanan-' . ($dataset?->versi ?? 'v3.2'),
            'model_lr' => 'MDL-LR-04 (v3.2)',
            'model_rf' => 'MDL-RF-04 (v3.2)',
            'granularitas' => 'Bulanan',
            'horizon' => '3 Bulan (Jan - Mar 2026)',
            'pembuat' => 'rina.analis',
            'waktu' => '05 Des 2026, 16:40 WIB',
            'ringkasan_temuan' => 'Proyeksi bulanan eksperimental 3 bulan awal 2026 menggunakan model LR & RF dengan Lag(1..3) dan Rolling(3).',
            'keterbatasan' => 'Model Bulanan berstatus Eksperimental (R² negatif pada 36 bulan historis & kalah tipis dari Baseline Naive).',
            'rows_json' => [
                $buildRow('Jan 2026', 0.94, 1.03),
                $buildRow('Feb 2026', 0.93, 1.04),
                $buildRow('Mar 2026', 0.95, 1.06),
            ],
        ]);

        AnalystPrediction::updateOrCreate(['kode' => 'PRD-2026-01'], [
            'judul' => 'Proyeksi Terpadu 4 Konfigurasi Kasus Cybercrime (12 Minggu & 6 Bulan)',
            'versi' => 'v1.0',
            'status' => 'DIPUBLIKASI',
            'sumber_data' => 'DS-V3 (' . ($dataset?->versi ?? 'v3.2-2025Q4') . ')',
            'model_lr' => 'MDL-LR-MGG-01 / MDL-LR-04',
            'model_rf' => 'MDL-RF-MGG-01 / MDL-RF-04',
            'granularitas' => 'Mingguan / Bulanan',
            'horizon' => '6 Bulan (Jan - Jun 2026) / 12 Minggu',
            'pembuat' => 'rina.analis',
            'waktu' => '05 Des 2026, 11:20 WIB',
            'ringkasan_temuan' => 'Proyeksi resmi horizon wajar (12 minggu tervalidasi & 6 bulan eksperimental) berbasis data simulasi data_kasus_bersih.csv (60.583 baris).',
            'keterbatasan' => 'Data simulasi 2023-2025. Hanya LR Mingguan yang saat ini mengalahkan Baseline Naive; prediksi Bulanan dibatasi 6 bulan dan berlabel Eksperimental; proyeksi 2026-2035 disajikan terpisah sebagai Skenario Proyeksi.',
            'rows_json' => [
                $buildRow('Jan 2026', 0.93, 1.03),
                $buildRow('Feb 2026', 0.92, 1.04),
                $buildRow('Mar 2026', 0.94, 1.06),
                $buildRow('Apr 2026', 0.95, 1.08),
                $buildRow('Mei 2026', 0.96, 1.09),
                $buildRow('Jun 2026', 0.96, 1.11),
            ],
        ]);

        ExecutiveDirective::updateOrCreate(['kode' => 'DIR-01'], [
            'pengirim' => 'Brigjen Pol. Drs. Teguh Santoso (Pimpinan)',
            'waktu' => '05 Des 2026, 10:15 WIB',
            'objek' => 'PRD-2026-01 (Horizon Wajar 12 Minggu / 6 Bulan)',
            'prioritas' => 'Tinggi',
            'status' => 'Baru',
            'isi' => 'Mohon pastikan setiap model yang dipublikasikan menyertakan perbandingan terhadap Baseline Naive serta pemisahan jelas antara prediksi ML dan Skenario Proyeksi 2026-2035.',
            'balasan' => '',
        ]);

        ExecutiveDirective::updateOrCreate(['kode' => 'DIR-02'], [
            'pengirim' => 'Brigjen Pol. Drs. Teguh Santoso (Pimpinan)',
            'waktu' => '02 Des 2026, 14:30 WIB',
            'objek' => 'Gerbang Baseline Naive & Label Data Simulasi',
            'prioritas' => 'Sedang',
            'status' => 'Selesai',
            'isi' => 'Model yang kalah dari Baseline Naive tidak boleh berstatus Hijau atau diaktifkan sebelum perbaikan (mis. diff_mode).',
            'balasan' => 'Siap Jenderal. Gerbang Baseline Naive dan label Data Simulasi telah diterapkan pada alur Analis & Pimpinan.',
        ]);

        AnalystEditLock::updateOrCreate(['objek' => ($dataset?->nama_berkas ?? 'data_kasus_bersih.csv') . ' (' . ($dataset?->versi ?? 'v3.2') . ')'], [
            'pemegang' => 'rina.analis (Anda)',
            'terkunci' => true,
            'sejak' => '06 Des 2026, 01:46 WIB',
        ]);
        AnalystEditLock::updateOrCreate(['objek' => 'MDL-LR-MGG-01 (v3.2-Mingguan)'], [
            'pemegang' => 'Tidak Terkunci',
            'terkunci' => false,
            'sejak' => '-',
        ]);
        AnalystEditLock::updateOrCreate(['objek' => 'PRD-2026-02 (v1.2 DRAFT)'], [
            'pemegang' => 'rina.analis (Anda)',
            'terkunci' => true,
            'sejak' => '06 Des 2026, 01:50 WIB',
        ]);

        AnalystWorkNote::updateOrCreate(['kode' => 'CMT-01'], [
            'penulis' => 'hendra.admin (Admin)',
            'waktu' => '05 Des 2026, 14:15 WIB',
            'objek' => 'Dataset ' . ($dataset?->versi ?? 'v3.2'),
            'pesan' => 'Impor data_kasus_bersih.csv (60.583 baris, 15 kolom) selesai & disetujui. 10 hari kosong ditandai ada_celah_data.',
        ]);
        AnalystWorkNote::updateOrCreate(['kode' => 'CMT-02'], [
            'penulis' => 'rina.analis (Analis)',
            'waktu' => '05 Des 2026, 15:00 WIB',
            'objek' => 'Dataset ' . ($dataset?->versi ?? 'v3.2'),
            'pesan' => 'Fitur Mingguan Lag(1..4)/Rolling(4) dan Bulanan Lag(1..3)/Rolling(3) siap; LR Mingguan lolos Baseline Naive.',
        ]);

        AnalystFeatureConfig::updateOrCreate(['kode' => 'FEAT-Mingguan-v3'], [
            'granularitas' => 'Mingguan',
            'tren' => true,
            'kalender' => true,
            'peristiwa_admin' => true,
            'lag' => true,
            'rolling' => true,
            'lag_params' => '1, 2, 3, 4',
            'rolling_params' => '4',
            'standard_scaler' => true,
            'updated_by' => 'rina.analis',
        ]);

        AnalystFeatureConfig::updateOrCreate(['kode' => 'FEAT-Bulanan-v3'], [
            'granularitas' => 'Bulanan',
            'tren' => true,
            'kalender' => true,
            'peristiwa_admin' => true,
            'lag' => true,
            'rolling' => true,
            'lag_params' => '1, 2, 3',
            'rolling_params' => '3',
            'standard_scaler' => true,
            'updated_by' => 'rina.analis',
        ]);

        AnalystTechnicalReport::updateOrCreate(['kode' => 'RPT-01'], [
            'jenis' => 'Evaluasi 4 Konfigurasi & Baseline Naive (LR/RF Mingguan & Bulanan)',
            'versi_sumber' => 'MDL-LR-MGG-01 (v3.2)',
            'format' => 'PDF',
            'pembuat' => 'rina.analis',
            'waktu' => '04 Des 2026, 15:40 WIB',
        ]);
        AnalystTechnicalReport::updateOrCreate(['kode' => 'RPT-02'], [
            'jenis' => 'Ringkasan Kualitas Data Bersih (60.583 Baris CSV & 80 Outlier)',
            'versi_sumber' => $dataset?->versi ?? 'v3.2-2025Q4',
            'format' => 'CSV',
            'pembuat' => 'rina.analis',
            'waktu' => '04 Des 2026, 11:10 WIB',
        ]);

        $entries = [
            ['ACT-209', '2026-12-06 01:45:00', 'rina.analis', 'Analis', '10.14.2.18', 'Login Sistem (RBAC Analis)', 'Sesi Analis', '-', 'Berhasil'],
            ['ACT-208', '2026-12-05 16:40:00', 'rina.analis', 'Analis', '10.14.2.18', 'Jalankan Prediksi 4 Konfigurasi (Mingguan/Bulanan)', 'BATCH-2026-001', '-', 'Berhasil'],
            ['ACT-207', '2026-12-05 11:20:00', 'rina.analis', 'Analis', '10.14.2.18', 'Uji Model vs Baseline Naive (FT-N-11)', 'MDL-LR-MGG-01 vs MDL-RF-MGG-01', '-', 'Berhasil'],
            ['ACT-206', '2026-12-04 15:35:00', 'rina.analis', 'Analis', '10.14.2.18', 'Tetapkan Model Aktif (FT-N-11)', 'MDL-LR-MGG-01 (v3.2-Mingguan)', 'DRAFT', 'AKTIF (Lolos Naive)'],
            ['ACT-205', '2026-12-03 09:05:00', 'rina.analis', 'Analis', '10.14.2.18', 'Akses Menu Pengaturan Sistem & Audit Global (FT-A)', '/admin/pengaturan', '-', 'Ditolak (HTTP 403)'],
        ];
        foreach ($entries as [$kode, $waktu, $pengguna, $peran, $ip, $aksi, $objek, $seb, $ses]) {
            AuditLog::updateOrCreate(['kode' => $kode], [
                'waktu' => $waktu,
                'pengguna' => $pengguna,
                'peran' => $peran,
                'ip' => $ip,
                'aksi' => $aksi,
                'objek' => $objek,
                'sebelum' => $seb,
                'sesudah' => $ses,
            ]);
        }
    }
}
