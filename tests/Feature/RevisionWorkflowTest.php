<?php

namespace Tests\Feature;

use App\Models\AnalystModel;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use App\Models\User;
use App\Services\GroupedPipelineService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RevisionWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Database belum aktif di environment pengujian: ' . $e->getMessage());
        }
    }

    private function makeUser(string $role, string $suffix = 'test'): User
    {
        return User::create([
            'name' => "{$role} {$suffix}",
            'username' => strtolower($role) . '.' . $suffix . '.' . uniqid(),
            'email' => strtolower($role) . '.' . $suffix . '.' . uniqid() . '@cybercrime.test',
            'peran' => $role,
            'status' => 'Aktif',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_strict_rbac_isolation_across_admin_analis_pimpinan(): void
    {
        $admin = $this->makeUser('Admin');
        $analis = $this->makeUser('Analis');
        $pimpinan = $this->makeUser('Pimpinan');

        $this->actingAs($admin)->get(route('analis.pelatihan-model'))->assertForbidden();
        $this->actingAs($admin)->get(route('pimpinan.dashboard'))->assertForbidden();

        $this->actingAs($analis)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($analis)->get(route('pimpinan.dashboard'))->assertForbidden();

        $this->actingAs($pimpinan)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($pimpinan)->get(route('analis.beranda'))->assertForbidden();
    }

    public function test_revised_admin_analis_pimpinan_routes_render_200(): void
    {
        $admin = $this->makeUser('Admin');
        $analis = $this->makeUser('Analis');
        $pimpinan = $this->makeUser('Pimpinan');

        $adminPages = [
            'admin.dashboard', 'admin.upload', 'admin.users',
            'admin.rbac', 'admin.security', 'admin.audit-log', 'admin.backup-restore',
        ];
        foreach ($adminPages as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk()->assertSee('theme-toggle-btn');
        }

        $analisPages = [
            'analis.beranda', 'analis.eda-ts', 'analis.rekayasa-fitur',
            'analis.pelatihan-model', 'analis.pengujian-test', 'analis.evaluasi-model',
            'analis.jalankan-prediksi', 'analis.prediksi-mingguan', 'analis.prediksi-bulanan',
            'analis.prediksi-tahunan', 'analis.hasil-prediksi', 'analis.review-publikasi',
        ];
        foreach ($analisPages as $name) {
            $this->actingAs($analis)->get(route($name))->assertOk()->assertSee('theme-toggle-btn');
        }

        $pimpinanPages = [
            'pimpinan.dashboard', 'pimpinan.prediksi-mingguan', 'pimpinan.prediksi-bulanan',
            'pimpinan.prediksi-tahunan', 'pimpinan.historis', 'pimpinan.laporan',
        ];
        foreach ($pimpinanPages as $name) {
            $this->actingAs($pimpinan)->get(route($name))->assertOk()->assertSee('theme-toggle-btn');
        }
    }

    public function test_removed_pages_and_components_are_not_registered(): void
    {
        $router = app('router');
        $removed = [
            'admin.rules', 'admin.outlier', 'admin.quality-report', 'admin.approval',
            'admin.master-dict', 'admin.date-gaps', 'admin.ext-calendar', 'admin.generator-agregasi',
            'admin.rekonsiliasi', 'admin.ekspor', 'admin.pusat-laporan', 'admin.kesiapan-data',
            'admin.integritas-manifest', 'admin.pengaturan', 'admin.retensi', 'admin.notifikasi',
            'admin.monitoring', 'admin.antrean-jadwal', 'admin.dashboard-pimpinan',
            'analis.validasi-data', 'analis.agregasi-ts', 'analis.katalog-fitur',
            'analis.pembagian-data', 'analis.validasi-split', 'analis.siklus-eksperimen',
            'analis.registri-model', 'analis.rekonsiliasi-prediksi', 'analis.prediksi-terolah',
            'analis.catatan-pimpinan', 'analis.pemantauan-model', 'analis.laporan-teknis', 'analis.aktivitas-saya',
            'pimpinan.ringkasan-prediksi', 'pimpinan.jenis-kejahatan', 'pimpinan.wilayah',
            'pimpinan.platform-modus', 'pimpinan.profil-korban', 'pimpinan.kerugian',
            'pimpinan.status-kanal', 'pimpinan.ringkasan-split', 'pimpinan.hasil-pengujian',
            'pimpinan.riwayat-kinerja', 'pimpinan.keandalan', 'pimpinan.peringatan',
            'pimpinan.catatan', 'pimpinan.riwayat-publikasi', 'pimpinan.favorit',
        ];
        foreach ($removed as $routeName) {
            $this->assertFalse($router->has($routeName), "Route {$routeName} seharusnya sudah dihapus.");
        }
    }

    public function test_seeded_three_datasets_twelve_models_and_weekly_to_monthly_sum(): void
    {
        // 1. Tiga pasang dataset V1, V2, V3 aktif & nol overlap
        foreach (['V1' => [22608, 9648], 'V2' => [9360, 4032], 'V3' => [59328, 25344]] as $code => [$expTr, $expTe]) {
            $dsv = DatasetVersion::where('dataset_code', $code)->where('aktif', true)->first();
            $this->assertNotNull($dsv, "Dataset {$code} harus aktif setelah seeding.");
            $this->assertSame($expTr, (int) $dsv->train_rows);
            $this->assertSame($expTe, (int) $dsv->test_rows);
            $this->assertSame(0, (int) $dsv->overlap_count);
        }

        // 2. 12 model aktif (3 dataset x 2 target x 2 algoritma)
        $models = AnalystModel::where('status', 'AKTIF')->whereIn('dataset_code', ['V1', 'V2', 'V3'])->get();
        $this->assertCount(12, $models);
        $this->assertCount(6, $models->where('target_metric', 'Total_Kasus'));
        $this->assertCount(6, $models->where('target_metric', 'Jumlah_Kerugian_Rp'));

        // 3. Penjumlahan Minggu 1-4 persis sama dengan angka Bulanan pada 2026-2035
        $pipeline = app(GroupedPipelineService::class);
        $fc = $pipeline->getForecastData('V1', [], null, 2026, 2035);
        $this->assertCount(480, $fc['weekly']);  // 10 thn x 12 bln x 4 minggu
        $this->assertCount(120, $fc['monthly']); // 10 thn x 12 bln
        $this->assertCount(10, $fc['yearly']);   // 2026..2035

        $jan2026Weeks = collect($fc['weekly'])->where('tahun', 2026)->where('bulan', 1);
        $jan2026Month = collect($fc['monthly'])->where('tahun', 2026)->where('bulan', 1)->first();
        $this->assertEquals($jan2026Weeks->sum('lr_kasus'), $jan2026Month['lr_kasus']);
        $this->assertEquals($jan2026Weeks->sum('rf_kasus'), $jan2026Month['rf_kasus']);
        $this->assertEquals($jan2026Weeks->sum('lr_kerugian_rp'), $jan2026Month['lr_kerugian_rp']);
    }

    public function test_grouped_csv_validation_rejects_mismatched_columns(): void
    {
        $pipeline = app(GroupedPipelineService::class);
        $badPath = tempnam(sys_get_temp_dir(), 'bad_v1_');
        file_put_contents($badPath, "Tahun,Bulan,Salah\n2023,1,10\n");

        $goodPath = database_path('seeders/data_dummy/' . GroupedPipelineService::DATASETS['V1']['test_file']);
        $res = $pipeline->validateCsvPair('V1', $badPath, $goodPath);
        @unlink($badPath);

        $this->assertFalse($res['ok']);
        $this->assertStringContainsString('Struktur kolom', $res['error']);
    }

    public function test_pimpinan_excel_csv_and_filtered_views_work(): void
    {
        $pimpinan = $this->makeUser('Pimpinan');
        $batch = PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id')->first();
        $this->assertNotNull($batch);

        $this->actingAs($pimpinan)->get(route('pimpinan.dashboard', [
            'dataset' => 'V2',
            'tahun' => 2030,
            'platform' => 'WhatsApp',
            'jenis_kejahatan' => 'Penipuan Online',
        ]))->assertOk()->assertSee('Proyeksi');

        $this->actingAs($pimpinan)->get(route('pimpinan.prediksi-tahunan', ['dataset' => 'V3', 'wilayah' => 'DKI Jakarta']))
            ->assertOk()
            ->assertSee('Proyeksi / Skenario');

        $this->actingAs($pimpinan)->get(route('pimpinan.prediksi.export', ['scope' => 'mingguan', 'dataset' => 'V1', 'tahun' => 2026]))
            ->assertOk();

        $this->actingAs($pimpinan)->get(route('pimpinan.laporan.excel', $batch))
            ->assertOk();

        foreach (['pimpinan.prediksi-mingguan', 'pimpinan.prediksi-bulanan', 'pimpinan.prediksi-tahunan'] as $routeName) {
            $resp = $this->actingAs($pimpinan)->get(route($routeName, ['dataset' => 'V2_test']));
            $resp->assertOk()
                ->assertSee('Dataset Training 70% V1')
                ->assertSee('Dataset Testing 30% V1')
                ->assertSee('Dataset Training 70% V2')
                ->assertSee('Dataset Testing 30% V2')
                ->assertSee('Dataset Training 70% V3')
                ->assertSee('Dataset Testing 30% V3');
        }

        $this->actingAs($pimpinan)->get(route('pimpinan.prediksi-mingguan', ['dataset' => 'V1']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');

        $this->actingAs($pimpinan)->get(route('pimpinan.prediksi-bulanan', ['dataset' => 'V1']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Triwulan (Q1–Q4)')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');

        $this->actingAs($pimpinan)->get(route('pimpinan.prediksi-tahunan', ['dataset' => 'V1']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Tahunan (2026–2035)')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');
    }

    public function test_analis_forecast_views_support_train_70_and_test_30_dataset_dropdown(): void
    {
        $analis = $this->makeUser('Analis');

        foreach (['analis.prediksi-mingguan', 'analis.prediksi-bulanan', 'analis.prediksi-tahunan'] as $routeName) {
            $resp = $this->actingAs($analis)->get(route($routeName, ['dataset' => 'V2_test']));
            $resp->assertOk()
                ->assertSee('Dataset Training 70% V1')
                ->assertSee('Dataset Testing 30% V1')
                ->assertSee('Dataset Training 70% V2')
                ->assertSee('Dataset Testing 30% V2')
                ->assertSee('Dataset Training 70% V3')
                ->assertSee('Dataset Testing 30% V3');
        }

        $this->actingAs($analis)->get(route('analis.prediksi-mingguan', ['dataset' => 'V1_train']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');

        $this->actingAs($analis)->get(route('analis.prediksi-bulanan', ['dataset' => 'V1_train']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Triwulan (Q1–Q4)')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');

        $this->actingAs($analis)->get(route('analis.prediksi-tahunan', ['dataset' => 'V1_train']))
            ->assertOk()
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Batang')
            ->assertSee('Tahunan (2026–2035)')
            ->assertSee('Diagram Donuts')
            ->assertSee('Peta Google Maps')
            ->assertSee('pwFloat3D')
            ->assertSee('maps.google.com/maps');

        $pipeline = app(GroupedPipelineService::class);
        $fcAll = $pipeline->getForecastData('V1', [], null, 2026, 2026, false, 'all');
        $fcTrain = $pipeline->getForecastData('V1', [], null, 2026, 2026, false, 'train');
        $fcTest = $pipeline->getForecastData('V1', [], null, 2026, 2026, false, 'test');

        $this->assertEqualsWithDelta(0.70, $fcTrain['split_ratio'], 0.02);
        $this->assertEqualsWithDelta(0.30, $fcTest['split_ratio'], 0.02);
        $this->assertGreaterThan($fcTest['yearly'][0]['lr_kasus'], $fcTrain['yearly'][0]['lr_kasus']);
        $this->assertGreaterThan($fcTrain['yearly'][0]['lr_kasus'], $fcAll['yearly'][0]['lr_kasus']);
    }

    public function test_login_page_renders_cyber_3d_visual(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Cybercrime_%20Digital%20Threats%20and%20Security.png')
            ->assertSee('cyberBgFloat3D')
            ->assertSee('cyber-bg-tilt')
            ->assertDontSee('Platform analitik keamanan siber berbasis');
    }

    public function test_analis_jalankan_prediksi_displays_and_validates_admin_uploaded_datasets(): void
    {
        $analis = $this->makeUser('Analis');
        $v1 = DatasetVersion::where('dataset_code', 'V1')->where('aktif', true)->firstOrFail();
        $v2 = DatasetVersion::where('dataset_code', 'V2')->where('aktif', true)->firstOrFail();

        $this->actingAs($analis)
            ->get(route('analis.jalankan-prediksi'))
            ->assertOk()
            ->assertSee('Hasil Upload Admin')
            ->assertSee('dataset_versions[V1]')
            ->assertSee($v1->versi)
            ->assertSee($v1->train_filename);

        $pipeline = app(GroupedPipelineService::class);
        $resolved = $pipeline->resolveDatasetPairFiles($v1);
        $this->assertTrue($resolved['ok']);
        $this->assertFileExists($resolved['train_path']);
        $this->assertFileExists($resolved['test_path']);

        // Mismatched dataset version (V2 id submitted under V1) must be rejected
        $this->actingAs($analis)
            ->post(route('analis.jalankan-prediksi.run'), [
                'datasets' => ['V1'],
                'dataset_versions' => ['V1' => $v2->id],
                'split_mode' => 'csv',
                'end_year' => 2030,
            ])
            ->assertSessionHasErrors('dataset_versions');
    }

    public function test_analis_and_pimpinan_skenario_proyeksi_have_matching_crime_and_gender_dropdowns(): void
    {
        $analis = $this->makeUser('Analis');
        $pimpinan = $this->makeUser('Pimpinan');
        $pipeline = app(GroupedPipelineService::class);
        $v1Opts = $pipeline->getFilterOptions('V1');
        $crimeOpt = $v1Opts['jenis_kejahatan'][0] ?? null;
        $genderOpt = $v1Opts['jenis_kelamin_korban'][0] ?? null;
        $this->assertNotNull($crimeOpt);
        $this->assertNotNull($genderOpt);

        foreach (['analis.prediksi-tahunan', 'pimpinan.prediksi-tahunan'] as $routeName) {
            $actor = str_starts_with($routeName, 'analis.') ? $analis : $pimpinan;

            // V1: Wilayah + Jenis Kejahatan + Jenis Kelamin
            $this->actingAs($actor)
                ->get(route($routeName, [
                    'dataset' => 'V1_train',
                    'jenis_kejahatan' => $crimeOpt,
                    'jenis_kelamin_korban' => $genderOpt,
                ]))
                ->assertOk()
                ->assertSee('name="wilayah"', false)
                ->assertSee('name="jenis_kejahatan"', false)
                ->assertSee('name="jenis_kelamin_korban"', false)
                ->assertSee('lg:grid-cols-7', false);

            // V2: Platform + Jenis Kejahatan + Jenis Kelamin
            $this->actingAs($actor)
                ->get(route($routeName, ['dataset' => 'V2_train']))
                ->assertOk()
                ->assertSee('name="platform"', false)
                ->assertSee('name="jenis_kejahatan"', false)
                ->assertSee('name="jenis_kelamin_korban"', false);

            // V3: Wilayah + Platform + Jenis Kelamin (tanpa Jenis Kejahatan karena V3 tidak memuat dimensi tersebut)
            $this->actingAs($actor)
                ->get(route($routeName, ['dataset' => 'V3_train']))
                ->assertOk()
                ->assertSee('name="wilayah"', false)
                ->assertSee('name="platform"', false)
                ->assertSee('name="jenis_kelamin_korban"', false)
                ->assertDontSee('name="jenis_kejahatan"', false);
        }
    }

    public function test_pimpinan_historis_uses_seeders_data_dummy_dropdown_and_filters(): void
    {
        $pimpinan = $this->makeUser('Pimpinan');

        $this->actingAs($pimpinan)
            ->get(route('pimpinan.historis', ['dataset' => 'V1_train']))
            ->assertOk()
            ->assertSee('data training 70% cybercrime V1.csv')
            ->assertSee('data testing 30% cybercrime V1.csv')
            ->assertSee('data training 70% cybercrime V2.csv')
            ->assertSee('data testing 30% cybercrime V2.csv')
            ->assertSee('data training 70% cybercrime V3.csv')
            ->assertSee('data testing 30% cybercrime V3.csv')
            ->assertSee('22.608')
            ->assertSee('name="wilayah"', false)
            ->assertSee('name="jenis_kejahatan"', false)
            ->assertSee('name="jenis_kelamin_korban"', false)
            ->assertSee('Diagram Charts')
            ->assertSee('Diagram Donuts')
            ->assertSee('Google Maps Live')
            ->assertSee('maps.google.com/maps')
            ->assertSee('Distribusi: wilayah')
            ->assertSee('Distribusi: jenis kejahatan')
            ->assertSee('Distribusi: jenis kelamin korban');

        $this->actingAs($pimpinan)
            ->get(route('pimpinan.historis', ['dataset' => 'V1_test', 'tahun' => '2024']))
            ->assertOk()
            ->assertSee('data testing 30% cybercrime V1.csv')
            ->assertSee('Testing 30%');

        $this->actingAs($pimpinan)
            ->get(route('pimpinan.historis', ['dataset' => 'V2_test']))
            ->assertOk()
            ->assertSee('4.032')
            ->assertSee('name="platform"', false)
            ->assertSee('name="jenis_kejahatan"', false);

        $this->actingAs($pimpinan)
            ->get(route('pimpinan.historis', ['dataset' => 'V3_train']))
            ->assertOk()
            ->assertSee('59.328')
            ->assertSee('name="wilayah"', false)
            ->assertSee('name="platform"', false);
    }
}
