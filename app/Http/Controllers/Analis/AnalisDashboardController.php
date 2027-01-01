<?php

namespace App\Http\Controllers\Analis;

use App\Http\Controllers\Analis\Concerns\HasAnalisContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystModel;
use App\Models\DatasetVersion;
use App\Models\PredictionBatch;
use App\Models\SystemSetting;
use App\Services\GroupedPipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AnalisDashboardController extends Controller
{
    use HasAnalisContext;

    public function beranda(GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('beranda');

        $versionsByCode = Cache::remember('analis_active_versions_by_code_v1', 300, function () {
            return DatasetVersion::select(['id', 'dataset_code', 'versi', 'aktif'])
                ->whereIn('dataset_code', array_keys(GroupedPipelineService::DATASETS))
                ->where('aktif', true)
                ->get()
                ->keyBy('dataset_code');
        });

        $datasetSummaries = [];
        foreach (GroupedPipelineService::DATASETS as $dsCode => $spec) {
            $stats = $pipeline->getDatasetSummaryStats($dsCode);
            $dsv = $versionsByCode->get($dsCode);
            $datasetSummaries[$dsCode] = [
                'code' => $dsCode,
                'label' => $spec['label'],
                'dims' => $spec['dims'],
                'version' => $dsv?->versi ?? '-',
                'train_rows' => $stats['split_stats']['train']->rows_cnt ?? 0,
                'test_rows' => $stats['split_stats']['test']->rows_cnt ?? 0,
                'total_kasus' => $stats['total_kasus'],
                'total_kerugian' => $stats['total_kerugian'],
            ];
        }

        $models = $ctx['activeModels'];

        $publishedBatch = $pipeline->getLatestBatch('Published');
        $latestForecastV1 = $pipeline->getForecastData('V1', [], $ctx['latestBatch']?->batch_id, 2026, 2026);
        $yearlyPreviewV1 = collect($latestForecastV1['monthly'] ?? []);

        return view('analis.pages.beranda', array_merge($ctx, compact(
            'datasetSummaries', 'models', 'publishedBatch', 'yearlyPreviewV1'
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
        $this->logAudit('Perbarui Profil Analis', $user->username ?? $user->email, '-', 'Profil diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Profil Analis berhasil diperbarui.']);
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

        $this->logAudit('Ganti Kata Sandi Analis', $user->username ?? $user->email, '-', 'Kata sandi diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Kata sandi berhasil diperbarui.']);
    }
}
