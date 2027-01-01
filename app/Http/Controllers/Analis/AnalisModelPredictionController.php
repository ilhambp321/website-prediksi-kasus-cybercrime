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
use Illuminate\Support\Facades\DB;

class AnalisModelPredictionController extends Controller
{
    use HasAnalisContext;

    public function edaTs(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('eda-ts');
        $datasetCode = in_array($request->query('dataset'), ['V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'V1';
        $splitType = in_array($request->query('split'), ['all', 'train', 'test'], true)
            ? $request->query('split')
            : 'all';

        $stats = $pipeline->getHistoricalStats($datasetCode, ['split_type' => $splitType === 'all' ? null : $splitType]);

        return view('analis.pages.eda-ts', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'datasetCode' => $datasetCode,
            'splitType' => $splitType,
            'stats' => $stats,
        ]));
    }

    public function exportEda(Request $request, GroupedPipelineService $pipeline)
    {
        $datasetCode = in_array($request->query('dataset'), ['V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'V1';
        $stats = $pipeline->getHistoricalStats($datasetCode);

        return response()->streamDownload(function () use ($stats, $datasetCode) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Dataset', 'Tahun', 'Bulan', 'Total_Kasus', 'Jumlah_Kerugian_Rp']);
            foreach ($stats['monthly'] as $m) {
                fputcsv($out, [$datasetCode, $m->tahun, $m->bulan, $m->kasus, $m->kerugian]);
            }
            fclose($out);
        }, "eda_historis_{$datasetCode}.csv");
    }

    public function rekayasaFitur(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->analisContext('rekayasa-fitur');
        $datasetCode = in_array($request->query('dataset'), ['V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'V1';
        $splitPreview = $request->query('split', 'train') === 'test' ? 'test' : 'train';

        $spec = GroupedPipelineService::DATASETS[$datasetCode];
        $useLog1pLoss = SystemSetting::getValue('feature_use_log1p_loss', '1') === '1';
        $clampZero = SystemSetting::getValue('feature_clamp_min_zero', '1') === '1';
        $splitMode = SystemSetting::getValue('feature_split_mode', 'csv');

        $sampleRows = DB::table('cybercrime_grouped_records')
            ->where('dataset_code', $datasetCode)
            ->where('split_type', $splitPreview)
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->orderBy('minggu_ke')
            ->limit(15)
            ->get()
            ->map(function ($r) {
                $timeIdx = ($r->tahun - 2023) * 48 + ($r->bulan - 1) * 4 + $r->minggu_ke;
                $sinB = round(sin(2 * M_PI * $r->bulan / 12), 4);
                $cosB = round(cos(2 * M_PI * $r->bulan / 12), 4);
                $r->time_index = $timeIdx;
                $r->sin_bulan = $sinB;
                $r->cos_bulan = $cosB;
                $r->log1p_kerugian = round(log1p((float) $r->jumlah_kerugian_rp), 4);
                return $r;
            });

        $datasetVersions = [];
        foreach (['V1', 'V2', 'V3'] as $c) {
            $datasetVersions[$c] = DatasetVersion::where('dataset_code', $c)->where('aktif', true)->first();
        }

        return view('analis.pages.rekayasa-fitur', array_merge($ctx, compact(
            'datasetCode', 'splitPreview', 'spec', 'useLog1pLoss', 'clampZero', 'splitMode', 'sampleRows', 'datasetVersions'
        ) + ['datasetSpecs' => GroupedPipelineService::DATASETS]));
    }

    public function saveRekayasaFitur(Request $request)
    {
        $data = $request->validate([
            'split_mode' => ['required', 'in:csv,chronological'],
        ]);

        SystemSetting::setValue('feature_split_mode', $data['split_mode']);
        SystemSetting::setValue('feature_use_log1p_loss', $request->boolean('use_log1p_loss', true) ? '1' : '0');
        SystemSetting::setValue('feature_clamp_min_zero', $request->boolean('clamp_min_zero', true) ? '1' : '0');

        $this->logAudit('Simpan Konfigurasi Rekayasa Fitur', 'FTR-GROUPED-V1V2V3', '-', "Split: {$data['split_mode']}, log1p kerugian aktif");
        return back()->with('toast', ['type' => 'success', 'msg' => 'Konfigurasi rekayasa fitur & transformasi target disimpan.']);
    }

    public function pelatihanModel(Request $request)
    {
        $ctx = $this->analisContext('pelatihan-model');
        $models = AnalystModel::whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->orderByDesc('status')
            ->orderBy('dataset_code')
            ->orderBy('target_metric')
            ->orderBy('jenis')
            ->get();

        $splitMode = SystemSetting::getValue('feature_split_mode', 'csv');

        return view('analis.pages.pelatihan-model', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'models' => $models,
            'splitMode' => $splitMode,
        ]));
    }

    public function trainModel(Request $request, GroupedPipelineService $pipeline)
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $data = $request->validate([
            'datasets' => ['required', 'array', 'min:1'],
            'datasets.*' => ['in:V1,V2,V3'],
            'split_mode' => ['required', 'in:csv,chronological'],
            'end_year' => ['required', 'integer', 'min:2026', 'max:2035'],
        ]);

        $actor = $request->user()->username ?? 'rina.analis';
        $res = $pipeline->trainAllModels(
            $data['datasets'],
            $data['split_mode'],
            2026,
            (int) $data['end_year'],
            $actor,
            false
        );

        if (empty($res['ok'])) {
            return back()->with('toast', ['type' => 'error', 'msg' => $res['error'] ?? 'Pelatihan model gagal dijalankan.']);
        }

        return redirect()->route('analis.pelatihan-model')
            ->with('toast', ['type' => 'success', 'msg' => 'Berhasil melatih ' . count($res['models']) . ' model dan membentuk proyeksi 2026–' . $data['end_year'] . ' (Batch: ' . $res['batch_id'] . ').']);
    }

    public function evaluasiModel(Request $request)
    {
        $ctx = $this->analisContext('evaluasi-model');
        $datasetCode = in_array($request->query('dataset'), ['Semua', 'V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'Semua';

        $models = AnalystModel::whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->when($datasetCode !== 'Semua', fn ($q) => $q->where('dataset_code', $datasetCode))
            ->orderByDesc('status')
            ->orderBy('dataset_code')
            ->orderBy('target_metric')
            ->orderBy('jenis')
            ->get();

        return view('analis.pages.evaluasi-model', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'datasetCode' => $datasetCode,
            'models' => $models,
        ]));
    }

    public function activateModel(Request $request)
    {
        $data = $request->validate([
            'model_id' => ['required', 'exists:analyst_models,id'],
            'action' => ['required', 'in:activate,archive'],
        ]);

        $model = AnalystModel::findOrFail($data['model_id']);
        $newStatus = $data['action'] === 'activate' ? 'AKTIF' : 'DIARSIPKAN';
        $model->update(['status' => $newStatus]);
        Cache::flush();

        $this->logAudit("Ubah Status Model ({$newStatus})", $model->kode, '-', $newStatus);
        return back()->with('toast', ['type' => 'success', 'msg' => "Model {$model->kode} diubah menjadi {$newStatus}."]);
    }

    public function hasilPrediksi()
    {
        $ctx = $this->analisContext('hasil-prediksi');
        $batches = PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')
            ->orderByDesc('id')
            ->get();

        return view('analis.pages.hasil-prediksi', array_merge($ctx, compact('batches')));
    }
}
