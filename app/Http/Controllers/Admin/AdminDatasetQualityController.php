<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HasAdminContext;
use App\Http\Controllers\Controller;
use App\Models\DatasetVersion;
use App\Services\GroupedPipelineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminDatasetQualityController extends Controller
{
    use HasAdminContext;

    public function upload(Request $request, GroupedPipelineService $pipeline)
    {
        $ctx = $this->adminContext('upload');
        $selectedCode = in_array($request->query('dataset'), ['V1', 'V2', 'V3'], true)
            ? $request->query('dataset')
            : 'V1';

        $datasets = DatasetVersion::whereIn('dataset_code', ['V1', 'V2', 'V3'])
            ->orderBy('dataset_code')
            ->orderByDesc('id')
            ->get();

        $activeByCode = [];
        foreach (['V1', 'V2', 'V3'] as $code) {
            $activeByCode[$code] = $datasets->where('dataset_code', $code)->where('aktif', true)->first()
                ?? $datasets->where('dataset_code', $code)->first();
        }

        // Gabung Pratinjau & Profil ringan dari dataset terpilih
        $previewSplit = $request->query('split', 'train') === 'test' ? 'test' : 'train';
        $sampleRows = DB::table('cybercrime_grouped_records')
            ->where('dataset_code', $selectedCode)
            ->where('split_type', $previewSplit)
            ->orderBy('tahun')
            ->orderBy('bulan')
            ->orderBy('minggu_ke')
            ->limit(15)
            ->get();

        return view('admin.pages.upload', array_merge($ctx, [
            'datasetSpecs' => GroupedPipelineService::DATASETS,
            'selectedCode' => $selectedCode,
            'datasets' => $datasets,
            'activeByCode' => $activeByCode,
            'previewSplit' => $previewSplit,
            'sampleRows' => $sampleRows,
            'preview' => session('upload_preview'),
            'uploadError' => session('upload_error'),
        ]));
    }

    public function inspectUpload(Request $request, GroupedPipelineService $pipeline)
    {
        $data = $request->validate([
            'dataset_code' => ['required', 'in:V1,V2,V3'],
            'train_file' => ['required', 'file', 'mimes:csv,txt', 'max:102400'],
            'test_file' => ['required', 'file', 'mimes:csv,txt', 'max:102400'],
        ]);

        $dsCode = $data['dataset_code'];
        $trFile = $request->file('train_file');
        $teFile = $request->file('test_file');

        $val = $pipeline->validateCsvPair($dsCode, $trFile->getRealPath(), $teFile->getRealPath());
        if (empty($val['ok'])) {
            $this->logAudit('Validasi Pasangan CSV Ditolak', $dsCode, '-', $val['error']);
            return redirect()->route('admin.upload', ['dataset' => $dsCode])
                ->with('upload_error', [
                    'dataset_code' => $dsCode,
                    'errors' => [$val['error']],
                ]);
        }

        $trRel = $trFile->storeAs('temp_uploads', uniqid("tr_{$dsCode}_", true) . '.csv');
        $teRel = $teFile->storeAs('temp_uploads', uniqid("te_{$dsCode}_", true) . '.csv');

        return redirect()->route('admin.upload', ['dataset' => $dsCode])->with('upload_preview', [
            'dataset_code' => $dsCode,
            'train_name' => $trFile->getClientOriginalName(),
            'test_name' => $teFile->getClientOriginalName(),
            'train_path' => $trRel,
            'test_path' => $teRel,
            'n_train' => count($val['train_rows']),
            'n_test' => count($val['test_rows']),
            'overlap_count' => $val['overlap_count'],
            'expected_cols' => $val['expected_cols'],
            'preview_rows' => array_slice($val['train_rows'], 0, 8),
        ]);
    }

    public function confirmUpload(Request $request, GroupedPipelineService $pipeline)
    {
        $data = $request->validate([
            'dataset_code' => ['required', 'in:V1,V2,V3'],
            'train_path' => ['required', 'string'],
            'test_path' => ['required', 'string'],
            'train_name' => ['required', 'string'],
            'test_name' => ['required', 'string'],
        ]);

        if (!Storage::exists($data['train_path']) || !Storage::exists($data['test_path'])) {
            return redirect()->route('admin.upload', ['dataset' => $data['dataset_code']])
                ->with('toast', ['type' => 'error', 'msg' => 'Berkas sementara sudah kedaluwarsa, silakan unggah ulang.']);
        }

        $res = $pipeline->importDatasetPair(
            $data['dataset_code'],
            Storage::path($data['train_path']),
            Storage::path($data['test_path']),
            $data['train_name'],
            $data['test_name'],
            $request->user()->username ?? 'hendra.admin',
            true
        );

        Storage::delete([$data['train_path'], $data['test_path']]);

        if (empty($res['ok'])) {
            return redirect()->route('admin.upload', ['dataset' => $data['dataset_code']])
                ->with('toast', ['type' => 'error', 'msg' => $res['error'] ?? 'Gagal mengimpor pasangan CSV.']);
        }

        $dsv = $res['dataset'];
        $this->logAudit('Impor Pasangan CSV Baru', "{$dsv->dataset_code} ({$dsv->versi})", 'Versi Lama Diarsipkan', "Train {$dsv->train_rows} / Test {$dsv->test_rows}");

        return redirect()->route('admin.upload', ['dataset' => $data['dataset_code']])
            ->with('toast', ['type' => 'success', 'msg' => "Dataset {$dsv->dataset_code} versi {$dsv->versi} berhasil diimpor dan diaktifkan."]);
    }

    public function activateVersion(DatasetVersion $dataset)
    {
        $code = $dataset->dataset_code;
        if ($code) {
            DatasetVersion::where('dataset_code', $code)->update([
                'aktif' => false,
                'status' => 'Arsip',
                'status_std' => 'Archived',
            ]);
        }
        $dataset->update([
            'aktif' => true,
            'status' => 'Disetujui',
            'status_std' => 'Approved/Official',
        ]);

        Cache::flush();
        $this->logAudit('Aktifkan Versi Dataset', "{$code} ({$dataset->versi})", 'Arsip', 'Aktif');
        return redirect()->route('admin.upload', ['dataset' => $code ?? 'V1'])
            ->with('toast', ['type' => 'success', 'msg' => "Versi {$dataset->versi} untuk {$code} diaktifkan."]);
    }

    public function archiveVersion(DatasetVersion $dataset)
    {
        if ($dataset->aktif) {
            return back()->with('toast', ['type' => 'error', 'msg' => 'Versi aktif tidak dapat langsung diarsipkan. Aktifkan versi pengganti terlebih dahulu.']);
        }
        $dataset->update(['status' => 'Arsip', 'status_std' => 'Archived']);
        Cache::flush();
        $this->logAudit('Arsipkan Versi Dataset', "{$dataset->dataset_code} ({$dataset->versi})", 'Disetujui', 'Arsip');
        return back()->with('toast', ['type' => 'success', 'msg' => "Versi {$dataset->versi} berhasil diarsipkan."]);
    }

    public function downloadRaw(Request $request, DatasetVersion $dataset)
    {
        $split = $request->query('split', 'train') === 'test' ? 'test' : 'train';
        $code = $dataset->dataset_code ?? 'V1';
        $spec = GroupedPipelineService::DATASETS[$code] ?? null;
        $filename = $spec ? ($split === 'test' ? $spec['test_file'] : $spec['train_file']) : "{$code}_{$split}.csv";
        $path = database_path('seeders/data_dummy/' . $filename);

        if (is_file($path)) {
            $this->logAudit('Unduh CSV Dataset', "{$code} ({$split})", '-', $filename);
            return response()->download($path, $filename);
        }

        return back()->with('toast', ['type' => 'error', 'msg' => "Berkas fisik {$filename} tidak ditemukan."]);
    }
}
