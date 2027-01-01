<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pimpinan\Concerns\HasPimpinanContext;
use App\Models\AnalystModel;
use App\Models\SystemSetting;
use App\Services\GroupedPipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PimpinanDashboardController extends Controller
{
    use HasPimpinanContext;

    public function dashboard(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->pimpinanContext('dashboard');

        $datasetCode = in_array($request->query('dataset'), ['V1', 'V2', 'V3'], true) ? $request->query('dataset') : 'V1';
        $tahun = (int) $request->query('tahun', 2026);
        if ($tahun < 2026 || $tahun > 2035) {
            $tahun = 2026;
        }
        $filters = [
            'wilayah' => (string) $request->query('wilayah', 'Semua'),
            'platform' => (string) $request->query('platform', 'Semua'),
            'jenis_kejahatan' => (string) $request->query('jenis_kejahatan', 'Semua'),
            'jenis_kelamin_korban' => (string) $request->query('jenis_kelamin_korban', 'Semua'),
        ];
        $filterOptions = $pipeline->getFilterOptions($datasetCode);

        $publishedBatch = $ctx['publishedBatch'];
        $fc = $pipeline->getForecastData($datasetCode, $filters, $publishedBatch?->batch_id, 2026, 2035, false);

        $yearlyRows = collect($fc['yearly'] ?? []);
        $selectedYearRow = $yearlyRows->firstWhere('tahun', $tahun) ?? $yearlyRows->first();
        $monthlySelectedYear = collect($fc['monthly'] ?? [])->where('tahun', $tahun)->values();

        // Kartu Keandalan Model (hasil gabungan Ringkasan, Pengujian TEST & Keandalan Model)
        $datasetModels = $ctx['activeModels']->where('dataset_code', $datasetCode)->values();

        // Konteks historis terpisah untuk peta/distribusi dimensi (2023–2025)
        $histStats = $pipeline->getHistoricalStats($datasetCode, $filters);

        return view('pimpinan.pages.dashboard', array_merge($ctx, compact(
            'datasetCode', 'tahun', 'filters', 'filterOptions', 'yearlyRows',
            'selectedYearRow', 'monthlySelectedYear', 'datasetModels', 'histStats'
        ) + ['datasetSpecs' => GroupedPipelineService::DATASETS]));
    }

    public function historis(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->pimpinanContext('historis');
        $dummyDatasetOptions = $pipeline->getDummyDatasetSplitOptions();
        $defaultSelection = isset($dummyDatasetOptions['V1_train'])
            ? 'V1_train'
            : (array_key_first($dummyDatasetOptions) ?? 'V1');

        $rawSelection = (string) $request->query('dataset', $defaultSelection);
        if (!isset($dummyDatasetOptions[$rawSelection])) {
            $rawSelection = $defaultSelection;
        }
        $selectedOption = $dummyDatasetOptions[$rawSelection];
        $datasetSelection = $rawSelection;
        $datasetCode = $selectedOption['dataset'];
        $splitType = $selectedOption['split'];
        $tahunHist = (string) $request->query('tahun', 'Semua');
        if (!in_array($tahunHist, ['Semua', '2023', '2024', '2025'], true)) {
            $tahunHist = 'Semua';
        }

        $filters = [
            'split_type' => $splitType === 'all' ? null : $splitType,
            'tahun' => $tahunHist,
            'wilayah' => (string) $request->query('wilayah', 'Semua'),
            'platform' => (string) $request->query('platform', 'Semua'),
            'jenis_kejahatan' => (string) $request->query('jenis_kejahatan', 'Semua'),
            'jenis_kelamin_korban' => (string) $request->query('jenis_kelamin_korban', 'Semua'),
        ];

        $filterOptions = $pipeline->getFilterOptions($datasetCode);
        $stats = $pipeline->getHistoricalStats($datasetCode, $filters);

        $mapDatasetCode = in_array('Wilayah', GroupedPipelineService::DATASETS[$datasetCode]['dims'], true)
            ? $datasetCode
            : 'V1';
        $mapPoints = !empty($stats['map_points'])
            ? $stats['map_points']
            : ($pipeline->getHistoricalStats($mapDatasetCode, [
                'split_type' => $splitType === 'all' ? null : $splitType,
                'tahun' => $tahunHist,
                'jenis_kejahatan' => $filters['jenis_kejahatan'],
                'jenis_kelamin_korban' => $filters['jenis_kelamin_korban'],
            ])['map_points'] ?? []);

        $selectedProvince = $filters['wilayah'] !== 'Semua'
            ? $filters['wilayah']
            : ($mapPoints[0]['wilayah'] ?? 'DKI Jakarta');

        return view('pimpinan.pages.historis', array_merge($ctx, compact(
            'datasetSelection',
            'datasetCode',
            'splitType',
            'selectedOption',
            'dummyDatasetOptions',
            'tahunHist',
            'filters',
            'filterOptions',
            'stats',
            'mapDatasetCode',
            'mapPoints',
            'selectedProvince'
        ) + ['datasetSpecs' => GroupedPipelineService::DATASETS]));
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = $request->user();
        $user->update($data);
        $this->logAudit('Perbarui Profil Pimpinan', $user->username ?? $user->email, '-', 'Profil diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Profil Pimpinan berhasil diperbarui.']);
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

        $this->logAudit('Ganti Kata Sandi Pimpinan', $user->username ?? $user->email, '-', 'Kata sandi diperbarui');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Kata sandi berhasil diperbarui.']);
    }
}
