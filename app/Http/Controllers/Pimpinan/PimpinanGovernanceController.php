<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pimpinan\Concerns\HasPimpinanContext;
use App\Models\AnalystModel;
use App\Models\ReportExport;
use App\Services\GroupedPipelineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PimpinanGovernanceController extends Controller
{
    use HasPimpinanContext;

    public function laporan()
    {
        $ctx = $this->pimpinanContext('laporan');
        $downloadHistory = ReportExport::orderByDesc('id')->limit(15)->get();
        return view('pimpinan.pages.laporan', array_merge($ctx, compact('downloadHistory') + ['datasetSpecs' => GroupedPipelineService::DATASETS]));
    }

    public function generateLaporan(Request $request, GroupedPipelineService $pipeline)
    {
        $data = $request->validate([
            'dataset_code' => ['required', 'in:V1,V2,V3'],
            'format' => ['required', 'in:CSV,PDF'],
        ]);

        $dsCode = $data['dataset_code'];
        $batch = $pipeline->getLatestBatch('Published') ?? $pipeline->getLatestBatch();
        $fc = $pipeline->getForecastData($dsCode, [], $batch?->batch_id, 2026, 2035);
        $username = $request->user()->username ?? 'teguh.pimpinan';

        ReportExport::create([
            'kode' => 'EXP-' . now()->format('His'),
            'siapa' => $username,
            'apa' => "Ringkasan Proyeksi {$dsCode} (2026–2035)",
            'format' => $data['format'],
            'kapan' => now()->format('Y-m-d H:i:s'),
        ]);
        $this->logAudit("Unduh Laporan {$data['format']} Pimpinan", $dsCode);

        if ($data['format'] === 'PDF') {
            $models = AnalystModel::where('status', 'AKTIF')->where('dataset_code', $dsCode)->get();
            $pdf = Pdf::loadView('pimpinan.exports.summary-pdf', [
                'datasetCode' => $dsCode,
                'spec' => GroupedPipelineService::DATASETS[$dsCode],
                'batch' => $batch,
                'yearly' => $fc['yearly'] ?? [],
                'models' => $models,
            ]);
            return $pdf->download("ringkasan_proyeksi_{$dsCode}.pdf");
        }

        return response()->streamDownload(function () use ($fc, $dsCode) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Dataset', 'Tahun', 'LR_Total_Kasus', 'RF_Total_Kasus', 'LR_Kerugian_Rp', 'RF_Kerugian_Rp', 'Status']);
            foreach ($fc['yearly'] ?? [] as $r) {
                fputcsv($out, [$dsCode, $r['tahun'], $r['lr_kasus'], $r['rf_kasus'], $r['lr_kerugian_rp'], $r['rf_kerugian_rp'], $r['label_status']]);
            }
            fclose($out);
        }, "ringkasan_proyeksi_{$dsCode}_2026_2035.csv");
    }
}
