<?php

namespace App\Http\Controllers\Analis;

use App\Http\Controllers\Analis\Concerns\HasAnalisContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystModel;
use App\Models\PredictionBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AnalisPublicationMonitorController extends Controller
{
    use HasAnalisContext;

    public function reviewPublikasi(Request $request)
    {
        $ctx = $this->analisContext('review-publikasi');
        $batches = PredictionBatch::where('batch_id', 'like', 'BATCH-WOM-%')->orderByDesc('id')->get();
        $selectedId = $request->query('batch', $batches->first()?->batch_id);
        $selectedBatch = $batches->firstWhere('batch_id', $selectedId) ?? $batches->first();
        $models = AnalystModel::where('status', 'AKTIF')
            ->whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->orderBy('dataset_code')
            ->orderBy('target_metric')
            ->orderBy('jenis')
            ->get();

        return view('analis.pages.review-publikasi', array_merge($ctx, compact('batches', 'selectedBatch', 'models')));
    }

    public function publishPrediksi(Request $request, PredictionBatch $batch)
    {
        $data = $request->validate([
            'ringkasan_temuan' => ['required', 'string', 'min:10'],
            'keterbatasan' => ['required', 'string', 'min:10'],
        ]);

        PredictionBatch::where('publication_status', 'Published')
            ->where('id', '!=', $batch->id)
            ->update(['publication_status' => 'Archived']);

        $username = $request->user()->username ?? 'rina.analis';
        $batch->update([
            'publication_status' => 'Published',
            'ringkasan_temuan' => $data['ringkasan_temuan'],
            'keterbatasan' => $data['keterbatasan'],
            'published_by' => $username,
            'published_at' => now(),
        ]);

        $this->logAudit('Publikasikan Batch Proyeksi ke Pimpinan', $batch->batch_id, 'Draft', 'Published');
        Cache::flush();
        return redirect()->route('analis.review-publikasi', ['batch' => $batch->batch_id])
            ->with('toast', ['type' => 'success', 'msg' => "Batch {$batch->batch_id} resmi dipublikasikan ke Portal Pimpinan."]);
    }

    public function withdrawPrediksi(Request $request, PredictionBatch $batch)
    {
        $data = $request->validate([
            'alasan_tarik' => ['required', 'string', 'min:5'],
        ]);

        $batch->update([
            'publication_status' => 'Withdrawn',
            'alasan_tarik' => $data['alasan_tarik'],
        ]);
        Cache::flush();

        $this->logAudit('Tarik Publikasi dari Pimpinan', $batch->batch_id, 'Published', "Withdrawn ({$data['alasan_tarik']})");
        return redirect()->route('analis.review-publikasi', ['batch' => $batch->batch_id])
            ->with('toast', ['type' => 'warning', 'msg' => "Publikasi batch {$batch->batch_id} ditarik kembali dari tampilan Pimpinan."]);
    }
}
