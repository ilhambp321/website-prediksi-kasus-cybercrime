<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BackupRecord;
use App\Models\ReportExport;
use App\Models\User;
use App\Services\GroupedPipelineService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CybercrimeDummySeeder extends Seeder
{
    public function run(): void
    {
        DB::disableQueryLog();
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        foreach ([
            'grouped_forecasts',
            'cybercrime_grouped_records',
            'prediction_batch_items',
            'prediction_reconciliations',
            'prediction_batches',
            'prediction_wom_forecasts',
            'analyst_models',
            'analyst_predictions',
            'analyst_experiments',
            'analyst_feature_datasets',
            'dataset_splits',
            'daily_aggregates',
            'clean_cybercrime_reports',
            'raw_cybercrime_reports',
            'dataset_versions',
            'backup_records',
            'restore_records',
            'report_exports',
            'audit_logs',
        ] as $tbl) {
            if (DB::getSchemaBuilder()->hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Peran & Pengguna
        $roleAdmin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $roleAnalis = Role::firstOrCreate(['name' => 'Analis', 'guard_name' => 'web']);
        $rolePimpinan = Role::firstOrCreate(['name' => 'Pimpinan', 'guard_name' => 'web']);

        $usersData = [
            [
                'name' => 'AKBP Hendra Wijaya, S.Kom.',
                'username' => 'hendra.admin',
                'email' => 'hendra.wijaya@siber.polri.go.id',
                'peran' => 'Admin',
                'status' => 'Aktif',
                'sesi_aktif' => true,
                'wajib_ganti_sandi' => false,
                'last_login_at' => Carbon::parse('2026-12-24 08:30:00'),
                'last_login_ip' => '10.24.18.101',
                'created_at' => Carbon::parse('2023-01-10 08:00:00'),
                'role' => $roleAdmin,
            ],
            [
                'name' => 'Rina Kusumawardani, M.Stat.',
                'username' => 'rina.analis',
                'email' => 'rina.k@siber.polri.go.id',
                'peran' => 'Analis',
                'status' => 'Aktif',
                'sesi_aktif' => true,
                'wajib_ganti_sandi' => false,
                'last_login_at' => Carbon::parse('2026-12-24 09:15:00'),
                'last_login_ip' => '10.24.18.114',
                'created_at' => Carbon::parse('2023-02-14 08:00:00'),
                'role' => $roleAnalis,
            ],
            [
                'name' => 'Brigjen Pol. Drs. Teguh Santoso',
                'username' => 'teguh.pimpinan',
                'email' => 'teguh.s@siber.polri.go.id',
                'peran' => 'Pimpinan',
                'status' => 'Aktif',
                'sesi_aktif' => false,
                'wajib_ganti_sandi' => false,
                'last_login_at' => Carbon::parse('2026-12-24 07:45:00'),
                'last_login_ip' => '10.24.18.120',
                'created_at' => Carbon::parse('2023-01-05 08:00:00'),
                'role' => $rolePimpinan,
            ],
            [
                'name' => 'Bima Prakoso, S.T.',
                'username' => 'bima.admin2',
                'email' => 'bima.prakoso@siber.polri.go.id',
                'peran' => 'Admin',
                'status' => 'Aktif',
                'sesi_aktif' => false,
                'wajib_ganti_sandi' => false,
                'last_login_at' => Carbon::parse('2026-12-20 16:20:00'),
                'last_login_ip' => '10.24.18.105',
                'created_at' => Carbon::parse('2023-08-20 08:00:00'),
                'role' => $roleAdmin,
            ],
            [
                'name' => 'Nadia Permata, S.Si.',
                'username' => 'nadia.analis',
                'email' => 'nadia.p@siber.polri.go.id',
                'peran' => 'Analis',
                'status' => 'Nonaktif',
                'sesi_aktif' => false,
                'wajib_ganti_sandi' => true,
                'last_login_at' => Carbon::parse('2026-10-12 11:05:00'),
                'last_login_ip' => '10.24.18.119',
                'created_at' => Carbon::parse('2024-05-02 08:00:00'),
                'role' => $roleAnalis,
            ],
        ];

        $defaultPassword = Hash::make('Admin@Siber2026!');
        foreach ($usersData as $u) {
            $role = $u['role'];
            unset($u['role']);
            $u['password'] = $defaultPassword;
            $u['email_verified_at'] = now();
            $user = User::updateOrCreate(['username' => $u['username']], $u);
            $user->syncRoles([$role]);
        }

        // 2. Impor 3 Pasang Dataset Grouped (V1, V2, V3) dari database/seeders/data_dummy/
        $pipeline = app(GroupedPipelineService::class);
        $dummyDir = database_path('seeders/data_dummy');
        foreach (GroupedPipelineService::DATASETS as $dsCode => $spec) {
            $trPath = $dummyDir . DIRECTORY_SEPARATOR . $spec['train_file'];
            $tePath = $dummyDir . DIRECTORY_SEPARATOR . $spec['test_file'];
            $res = $pipeline->importDatasetPair($dsCode, $trPath, $tePath, $spec['train_file'], $spec['test_file'], 'hendra.admin');
            if (empty($res['ok'])) {
                throw new \RuntimeException("Gagal impor {$dsCode}: " . ($res['error'] ?? 'unknown error'));
            }
        }

        // 3. Latih 12 Model (V1/V2/V3 × Total_Kasus/Jumlah_Kerugian_Rp × LR/RF) & Publikasikan Proyeksi 2026–2035
        $trainRes = $pipeline->trainAllModels(['V1', 'V2', 'V3'], 'csv', 2026, 2035, 'rina.analis', true);
        if (empty($trainRes['ok'])) {
            throw new \RuntimeException('Gagal melatih 12 model Python ML: ' . ($trainRes['error'] ?? 'unknown error'));
        }

        // 4. Backup & Audit Log Awal (untuk halaman opsional Admin & Pimpinan)
        BackupRecord::create([
            'kode' => 'BKP-20261224',
            'waktu_backup' => Carbon::parse('2026-12-24 02:00:00'),
            'label_waktu' => '24 Des 2026, 02:00 WIB (Terjadwal)',
            'ukuran' => '42,8 MB',
            'status' => 'Berhasil',
            'cakupan' => 'Database + 3 Pasang Dataset (V1, V2, V3) + 12 Artefak Model ML | storage/app/backups/BKP-20261224.zip',
        ]);

        ReportExport::create([
            'kode' => 'EXP-2026-V1V2V3',
            'siapa' => 'teguh.pimpinan',
            'apa' => 'Laporan Proyeksi Mingguan M1–M4 & Tahunan 2026–2035 (Dataset V1, V2, V3)',
            'format' => 'Excel (.xlsx)',
            'kapan' => '2026-12-24 10:00:00',
        ]);

        AuditLog::record(
            'hendra.admin',
            'Admin',
            'UPLOAD_GROUPED_DATASET_PAIRS',
            'DS-V1, DS-V2, DS-V3',
            '-',
            'Mengunggah 3 pasang CSV Train 70% / Test 30% (V1, V2, V3) dengan validasi kolom & nol overlap.'
        );
    }
}
