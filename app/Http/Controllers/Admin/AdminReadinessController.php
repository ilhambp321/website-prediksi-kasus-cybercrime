<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HasAdminContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystModel;
use App\Models\CleanCybercrimeReport;
use App\Models\DailyAggregate;
use App\Models\DatasetSplit;
use App\Models\DatasetVersion;
use App\Models\DateGap;
use App\Models\IdConflict;
use App\Models\QuarantineItem;
use App\Models\ReportExport;
use App\Models\SynonymMapping;
use App\Models\SystemNotification;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminReadinessController extends Controller
{
    use HasAdminContext;

    public function kesiapanData()
    {
        $ctx = $this->adminContext('kesiapan-data');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;
        $datasets = DatasetVersion::orderByDesc('id')->get();
        $splits = DatasetSplit::with('datasetVersion')->orderByDesc('id')->get();
        $models = AnalystModel::orderByDesc('id')->get();

        // Monthly chronological observation distribution from clean_cybercrime_reports
        $monthlyRaw = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw("DATE_FORMAT(tanggal_lapor, '%Y-%m') as ym, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as loss")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $primarySplit = $splits->firstWhere('split_id', 'SPL-2026-01') ?? $splits->first();
        $trainStartYm = $primarySplit?->train_start?->format('Y-m') ?? '2023-04';
        $trainEndYm = $primarySplit?->train_end?->format('Y-m') ?? '2025-02';
        $testStartYm = $primarySplit?->test_start?->format('Y-m') ?? '2025-03';

        $monthlyTimeline = $monthlyRaw->map(function ($row) use ($trainStartYm, $trainEndYm, $testStartYm) {
            if ($row->ym < $trainStartYm) {
                $phase = 'Konteks Lag (3 Bulan Awal)';
            } elseif ($row->ym <= $trainEndYm) {
                $phase = 'TRAIN (70%)';
            } elseif ($row->ym >= $testStartYm) {
                $phase = 'TEST (30%)';
            } else {
                $phase = 'Konteks Lag';
            }
            return [
                'ym' => $row->ym,
                'total' => (int) $row->total,
                'loss' => (float) $row->loss,
                'phase' => $phase,
            ];
        })->values();

        // Live source issues check (hanya menu aktif)
        $pendingGaps3Plus = DateGap::where('dataset_version_id', $dsId)->where('panjang_hari', '>=', 3)->where('status', '!=', 'Ditetapkan')->count();
        $totalClean = CleanCybercrimeReport::where('dataset_version_id', $dsId)->count();
        $totalAgregat = (int) DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->sum('jumlah_kasus');
        $selisihAgregat = $totalAgregat - $totalClean;

        $sourceIssues = [
            [
                'kode' => 'ISU-01',
                'kategori' => 'Kelayakan Dataset Bersih (CSV 15 Kolom)',
                'status' => ($dataset?->status === 'Disetujui' && $totalClean > 0) ? 'Aman' : 'Perlu Persetujuan',
                'jumlah' => number_format($totalClean, 0, ',', '.') . ' baris',
                'detail' => 'Dataset bersih 2023–2025 (60.583 baris CSV, 15 kolom termasuk Ada_Nilai_Diisi & Outlier_Kerugian).',
                'route' => route('admin.quality-report'),
            ],
            [
                'kode' => 'ISU-02',
                'kategori' => 'Hari Tanpa Data (10 Hari Kosong Eksplisit)',
                'status' => $pendingGaps3Plus === 0 ? 'Aman' : 'Menunggu Keputusan',
                'jumlah' => DateGap::where('dataset_version_id', $dsId)->count() . ' rentang (' . $pendingGaps3Plus . ' belum putus)',
                'detail' => 'Celah seperti 12–15 Agu 2024 & 3–9 Feb 2025 ditandai ada_celah_data / hari_tanpa_data.',
                'route' => route('admin.date-gaps'),
            ],
            [
                'kode' => 'ISU-03',
                'kategori' => 'Pengaturan Tampilan Outlier_Kerugian',
                'status' => 'Aman',
                'jumlah' => CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('is_outlier_extreme', true)->count() . ' outlier',
                'detail' => '80 kasus outlier finansial dikelola via toggle tampilan tanpa mengubah nilai asli Kerugian_Rp.',
                'route' => route('admin.outlier'),
            ],
            [
                'kode' => 'ISU-04',
                'kategori' => 'Konsistensi Rekonsiliasi Agregat',
                'status' => ($selisihAgregat === 0 && $totalClean > 0) ? 'SIAP DIGUNAKAN' : 'Perlu Rekonsiliasi',
                'jumlah' => 'Selisih ' . number_format($selisihAgregat, 0, ',', '.'),
                'detail' => 'Total agregat harian harus cocok 100% dengan clean_cybercrime_reports.',
                'route' => route('admin.rekonsiliasi'),
            ],
        ];

        $this->logAudit('Akses Panel Kesiapan Data TRAIN/TEST Read-Only (F-ADM-33)', $dataset?->versi ?? '-', '-', 'Tampilan Read-Only');

        return view('admin.pages.kesiapan-data', array_merge($ctx, compact(
            'datasets', 'splits', 'models', 'monthlyTimeline', 'sourceIssues', 'totalClean', 'totalAgregat', 'selisihAgregat'
        )));
    }

    public function exportKesiapan(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $splits = DatasetSplit::orderByDesc('id')->get();
        $user = $request->user()->username ?? 'hendra.admin';

        ReportExport::create([
            'kode' => 'EXP-' . str_pad((string) (ReportExport::count() + 1), 2, '0', STR_PAD_LEFT),
            'siapa' => $user,
            'apa' => 'Ringkasan Kesiapan Data TRAIN/TEST & Manifest Read-Only (F-ADM-33)',
            'format' => 'CSV',
            'kapan' => now(),
        ]);
        $this->logAudit('Ekspor Ringkasan Kesiapan TRAIN/TEST (F-ADM-33)', $dataset?->versi ?? '-', '-', 'CSV diunduh (metadata saja)');

        return response()->streamDownload(function () use ($splits, $dataset) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Split_ID', 'Versi_Split', 'Dataset_Clean', 'Status_Sumber', 'Agregat_ID', 'Fitur_ID', 'Rasio', 'Cut_Off', 'TRAIN_Start', 'TRAIN_End', 'N_Train', 'TEST_Start', 'TEST_End', 'N_Test', 'Status_Validasi', 'Checksum_Sumber']);
            foreach ($splits as $sp) {
                fputcsv($out, [
                    $sp->split_id,
                    $sp->versi,
                    $sp->dataset_clean_version,
                    $sp->datasetVersion?->status ?? $dataset?->status ?? '-',
                    $sp->aggregate_id,
                    $sp->feature_dataset_id,
                    $sp->split_ratio,
                    $sp->cut_off_date?->format('Y-m-d'),
                    $sp->train_start?->format('Y-m-d'),
                    $sp->train_end?->format('Y-m-d'),
                    $sp->n_train,
                    $sp->test_start?->format('Y-m-d'),
                    $sp->test_end?->format('Y-m-d'),
                    $sp->n_test,
                    $sp->status,
                    $sp->source_checksum,
                ]);
            }
            fclose($out);
        }, 'ringkasan_kesiapan_train_test.csv');
    }

    public function eskalasiKesiapan(Request $request)
    {
        $data = $request->validate([
            'objek' => ['required', 'string', 'max:120'],
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Eskalasi Kesiapan',
            'target_role' => 'Analis',
            'judul' => "Eskalasi Ketidaksesuaian Sumber: {$data['objek']}",
            'isi' => $data['alasan'] . ' (Dikirim Admin dari F-ADM-33 kepada Analis).',
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'katalog-fitur',
        ]);

        $this->logAudit('Eskalasi Ketidaksesuaian Kesiapan TRAIN/TEST (F-ADM-33)', $data['objek'], '-', $data['alasan']);
        return back()->with('toast', ['type' => 'success', 'msg' => "Eskalasi untuk {$data['objek']} dikirim ke Analis dan dicatat di Audit Log."]);
    }

    public function integritasManifest(Request $request)
    {
        $ctx = $this->adminContext('integritas-manifest');
        $splits = DatasetSplit::with('datasetVersion')->orderByDesc('id')->get();
        $selectedCode = $request->query('split');
        $selectedSplit = $selectedCode
            ? ($splits->firstWhere('split_id', $selectedCode) ?? $splits->first())
            : $splits->first();

        $activeDataset = $ctx['activeDataset'];
        $reconcileOk = SystemSetting::getValue('reconcile_selisih', '0') === '0';

        // Compute live integrity checklist per split
        $splitsEvaluated = $splits->map(function (DatasetSplit $sp) use ($activeDataset, $reconcileOk) {
            $parent = $sp->datasetVersion;
            $isApproved = $parent && $parent->status === 'Disetujui';
            $isArchived = $parent && $parent->status === 'Arsip';
            $checksumMatch = $parent && $parent->checksum === $sp->source_checksum;
            $chronologicalOk = $sp->train_start && $sp->train_end && $sp->test_start && $sp->test_end
                && $sp->train_end->lt($sp->test_start);
            $countOk = ($sp->n_train + $sp->n_test) === $sp->n_total;
            $noLeakage = (bool) ($sp->preprocessing_manifest['target_kontemporer_dikeluarkan'] ?? true);
            $isStale = $isArchived || ($activeDataset && $parent && $parent->id !== $activeDataset->id && $parent->status === 'Arsip');

            if ($isStale) {
                $liveStatus = 'SUMBER KEDALUWARSA';
            } elseif (!$chronologicalOk || !$countOk || !$noLeakage) {
                $liveStatus = 'TIDAK VALID';
            } elseif (!$isApproved || !$reconcileOk || !$checksumMatch) {
                $liveStatus = 'PERLU PERHATIAN';
            } else {
                $liveStatus = 'VALID';
            }

            $sp->live_status = $liveStatus;
            $sp->checklist = [
                ['item' => 'Sumber Dataset BERSIH Disetujui Admin (F-ADM-15)', 'ok' => $isApproved, 'ket' => $parent ? "Status sumber: {$parent->status}" : 'Sumber tidak ditemukan'],
                ['item' => 'Agregat Time Series Sah & Terrekonsiliasi (F-ADM-30/35)', 'ok' => $reconcileOk && $sp->reconcile_status === 'SIAP DIGUNAKAN', 'ket' => "Status agregat: {$sp->reconcile_status}"],
                ['item' => 'Kronologi Benar (TRAIN lebih awal, TEST sesudah TRAIN)', 'ok' => $chronologicalOk, 'ket' => ($sp->train_start?->format('Y-m-d') . ' s.d. ' . $sp->train_end?->format('Y-m-d')) . ' < ' . ($sp->test_start?->format('Y-m-d') . ' s.d. ' . $sp->test_end?->format('Y-m-d'))],
                ['item' => 'Tanpa Overlap & Konsistensi Jumlah (N_train + N_test = N_total)', 'ok' => $chronologicalOk && $countOk, 'ket' => "{$sp->n_train} + {$sp->n_test} = {$sp->n_total} baris supervised"],
                ['item' => 'Anti-Leakage (Fit Preprocessing Hanya TRAIN, Tanpa Target Kontemporer)', 'ok' => $noLeakage, 'ket' => $sp->preprocessing_manifest['scaler'] ?? 'Fit TRAIN only'],
                ['item' => 'Kecocokan Checksum SHA-256 Sumber', 'ok' => $checksumMatch && !$isStale, 'ket' => $checksumMatch ? "Cocok ({$sp->source_checksum})" : "Berbeda / Versi sumber tergantikan"],
            ];

            return $sp;
        });

        if ($selectedSplit) {
            $selectedSplit = $splitsEvaluated->firstWhere('id', $selectedSplit->id) ?? $splitsEvaluated->first();
        }

        $this->logAudit('Pemeriksaan Integritas Manifest Split (F-ADM-34)', $selectedSplit?->split_id ?? '-', '-', 'Tinjauan Read-Only');

        return view('admin.pages.integritas-manifest', array_merge($ctx, [
            'splits' => $splitsEvaluated,
            'selectedSplit' => $selectedSplit,
        ]));
    }

    public function downloadAuditProof(Request $request, DatasetSplit $split)
    {
        $user = $request->user()->username ?? 'hendra.admin';
        ReportExport::create([
            'kode' => 'EXP-' . str_pad((string) (ReportExport::count() + 1), 2, '0', STR_PAD_LEFT),
            'siapa' => $user,
            'apa' => "Bukti Audit Manifest Split {$split->split_id} ({$split->versi})",
            'format' => 'CSV',
            'kapan' => now(),
        ]);
        $this->logAudit('Unduh Bukti Audit Manifest Split (F-ADM-34)', $split->split_id, '-', 'Bukti integritas diunduh');

        return response()->streamDownload(function () use ($split) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Field_Manifest', 'Nilai_Tercatat']);
            fputcsv($out, ['split_id / versi', "{$split->split_id} / {$split->versi}"]);
            fputcsv($out, ['pemilik_eksperimen', $split->created_by]);
            fputcsv($out, ['dataset_clean_version', $split->dataset_clean_version]);
            fputcsv($out, ['status_sumber_saat_ini', $split->datasetVersion?->status ?? '-']);
            fputcsv($out, ['source_checksum_manifest', $split->source_checksum]);
            fputcsv($out, ['source_checksum_dataset', $split->datasetVersion?->checksum ?? '-']);
            fputcsv($out, ['aggregate_id', $split->aggregate_id]);
            fputcsv($out, ['feature_dataset_id', $split->feature_dataset_id]);
            fputcsv($out, ['target / granularitas', "{$split->target} / {$split->granularitas}"]);
            fputcsv($out, ['metode_split', $split->metode_split]);
            fputcsv($out, ['split_ratio', $split->split_ratio]);
            fputcsv($out, ['n_context_lag', $split->n_context_lag]);
            fputcsv($out, ['rentang_train', ($split->train_start?->format('Y-m-d') ?? '-') . ' s.d. ' . ($split->train_end?->format('Y-m-d') ?? '-')]);
            fputcsv($out, ['rentang_test', ($split->test_start?->format('Y-m-d') ?? '-') . ' s.d. ' . ($split->test_end?->format('Y-m-d') ?? '-')]);
            fputcsv($out, ['n_total / n_train / n_test', "{$split->n_total} / {$split->n_train} / {$split->n_test}"]);
            fputcsv($out, ['feature_columns', implode('; ', $split->feature_columns ?? [])]);
            fputcsv($out, ['preprocessing_manifest', json_encode($split->preprocessing_manifest)]);
            fputcsv($out, ['status_validasi_manifest', $split->status]);
            fputcsv($out, ['catatan_koreksi_admin', $split->catatan_koreksi ?? '-']);
            fclose($out);
        }, "bukti_audit_manifest_{$split->split_id}.csv");
    }

    public function sendCorrectionNote(Request $request, DatasetSplit $split)
    {
        $data = $request->validate([
            'catatan_koreksi' => ['required', 'string', 'min:5'],
        ]);

        $admin = $request->user()->username ?? 'hendra.admin';
        $split->update([
            'catatan_koreksi' => $data['catatan_koreksi'],
            'dikoreksi_oleh' => $admin,
            'waktu_koreksi' => now(),
        ]);

        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Koreksi Manifest',
            'target_role' => 'Analis',
            'judul' => "Catatan Koreksi Admin untuk Manifest {$split->split_id}",
            'isi' => $data['catatan_koreksi'],
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'validasi-split',
        ]);

        $this->logAudit('Kirim Catatan Koreksi Manifest Split (F-ADM-34)', $split->split_id, '-', $data['catatan_koreksi']);
        return back()->with('toast', ['type' => 'success', 'msg' => "Catatan koreksi untuk {$split->split_id} disimpan dan dikirim ke Analis (tanpa mengubah rasio/cut-off Analis)."]);
    }
}
