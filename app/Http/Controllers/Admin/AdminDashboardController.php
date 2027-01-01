<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HasAdminContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\GroupedPipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminDashboardController extends Controller
{
    use HasAdminContext;

    public function dashboard(GroupedPipelineService $pipeline)
    {
        $ctx = $this->adminContext('dashboard');

        $activeVersionsByCode = Cache::remember('admin_active_versions_by_code_v1', 300, function () {
            return DatasetVersion::select(['id', 'kode', 'dataset_code', 'versi', 'status', 'aktif', 'train_rows', 'test_rows'])
                ->whereIn('dataset_code', array_keys(GroupedPipelineService::DATASETS))
                ->where('aktif', true)
                ->orderByDesc('id')
                ->get()
                ->keyBy('dataset_code');
        });

        $datasetSummaries = [];
        foreach (GroupedPipelineService::DATASETS as $dsCode => $spec) {
            $activeVersion = $activeVersionsByCode->get($dsCode);
            $stats = $pipeline->getDatasetSummaryStats($dsCode);
            $datasetSummaries[$dsCode] = [
                'code' => $dsCode,
                'label' => $spec['label'],
                'dims' => $spec['dims'],
                'version' => $activeVersion,
                'train_rows' => $stats['split_stats']['train']->rows_cnt ?? 0,
                'test_rows' => $stats['split_stats']['test']->rows_cnt ?? 0,
                'total_kasus' => $stats['total_kasus'],
                'total_kerugian' => $stats['total_kerugian'],
            ];
        }

        $uAgg = User::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN peran = 'Admin' THEN 1 ELSE 0 END) as admin_cnt,
            SUM(CASE WHEN peran = 'Analis' THEN 1 ELSE 0 END) as analis_cnt,
            SUM(CASE WHEN peran = 'Pimpinan' THEN 1 ELSE 0 END) as pimpinan_cnt,
            SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) as aktif_cnt
        ")->first();
        $totalUsers = (int) ($uAgg->total ?? 0);
        $aktifUsers = (int) ($uAgg->aktif_cnt ?? 0);
        $userStats = [
            'total' => $totalUsers,
            'admin' => (int) ($uAgg->admin_cnt ?? 0),
            'analis' => (int) ($uAgg->analis_cnt ?? 0),
            'pimpinan' => (int) ($uAgg->pimpinan_cnt ?? 0),
            'aktif' => $aktifUsers,
            'nonaktif' => max(0, $totalUsers - $aktifUsers),
        ];

        $dbOk = true;
        $dbMs = 0.0;
        try {
            $t0 = microtime(true);
            DB::select('SELECT 1');
            $dbMs = round((microtime(true) - $t0) * 1000, 1);
        } catch (\Throwable) {
            $dbOk = false;
        }
        $mlScriptExists = file_exists(base_path('ml/cybercrime_ml.py'));
        $modelStorageWritable = is_writable(storage_path('app'));
        $serviceStatuses = [
            ['nama' => 'Laravel App', 'status' => 'Online', 'detail' => 'PHP ' . PHP_VERSION, 'ok' => true],
            ['nama' => 'Python ML Engine', 'status' => $mlScriptExists ? 'Siap' : 'Tidak Tersedia', 'detail' => 'scikit-learn LR & RF', 'ok' => $mlScriptExists],
            ['nama' => 'Basis Data MySQL', 'status' => $dbOk ? 'Terhubung' : 'Terputus', 'detail' => $dbOk ? "{$dbMs} ms" : 'Error', 'ok' => $dbOk],
            ['nama' => 'Artefak 12 Model', 'status' => $modelStorageWritable ? 'Siap' : 'Read-Only', 'detail' => 'storage/app/ml_models', 'ok' => $modelStorageWritable],
        ];

        $recentAudits = AuditLog::select(['id', 'waktu', 'pengguna', 'peran', 'aksi', 'objek', 'sesudah'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();
        $modelsCount = $ctx['activeModelsCount'];

        return view('admin.pages.dashboard', array_merge($ctx, compact(
            'datasetSummaries', 'userStats', 'serviceStatuses', 'recentAudits', 'modelsCount'
        )));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = $request->user();
        $user->update($data);
        $this->logAudit('Perbarui Profil Admin', $user->username ?? $user->email, '-', 'Profil diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Profil Admin berhasil diperbarui.']);
    }

    public function updatePassword(Request $request)
    {
        $minLen = (int) SystemSetting::getValue('panjang_min_sandi', 8);
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', "min:{$minLen}", 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'wajib_ganti_sandi' => false,
        ]);

        $this->logAudit('Ganti Kata Sandi Admin', $user->username ?? $user->email, '-', 'Kata sandi diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Kata sandi berhasil diperbarui.']);
    }
}
