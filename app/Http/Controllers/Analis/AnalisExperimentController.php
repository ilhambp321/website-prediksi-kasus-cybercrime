<?php

namespace App\Http\Controllers\Analis;

use App\Http\Controllers\Analis\Concerns\HasAnalisContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystModel;
use App\Services\GroupedPipelineService;
use Illuminate\Http\Request;

class AnalisExperimentController extends Controller
{
    use HasAnalisContext;

    public function pengujianTest(Request $request)
    {
        $ctx = $this->analisContext('pengujian-test');
        $datasetCode = in_array($request->query('dataset'), ['Semua', 'V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'Semua';

        $models = AnalystModel::where('status', 'AKTIF')
            ->whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->when($datasetCode !== 'Semua', fn ($q) => $q->where('dataset_code', $datasetCode))
            ->orderBy('dataset_code')
            ->orderBy('target_metric')
            ->orderBy('jenis')
            ->get();

        return view('analis.pages.pengujian-test', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'datasetCode' => $datasetCode,
            'models' => $models,
        ]));
    }

    public function runTestEvaluation(Request $request, GroupedPipelineService $pipeline)
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $splitMode = $request->input('split_mode', 'csv') === 'chronological' ? 'chronological' : 'csv';
        $actor = $request->user()->username ?? 'rina.analis';
        $res = $pipeline->trainAllModels(['V1', 'V2', 'V3'], $splitMode, 2026, 2035, $actor, false);

        if (empty($res['ok'])) {
            return back()->with('toast', ['type' => 'error', 'msg' => $res['error'] ?? 'Evaluasi TEST gagal dijalankan.']);
        }

        return redirect()->route('analis.pengujian-test')
            ->with('toast', ['type' => 'success', 'msg' => "Evaluasi TEST & pengecekan nol-overlap selesai untuk 12 model (mode: {$splitMode})."]);
    }
}
