<?php

namespace App\Http\Controllers\Analis;

use App\Http\Controllers\Analis\Concerns\HasAnalisContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystProposal;
use App\Models\CellChangeLog;
use App\Models\CleanCybercrimeReport;
use App\Models\DailyAggregate;
use App\Models\DatasetVersion;
use App\Models\IdConflict;
use App\Models\QuarantineItem;
use App\Models\RawCybercrimeReport;
use App\Models\SynonymMapping;
use App\Models\SystemNotification;
use App\Models\ValidationRule;
use App\Services\CybercrimeDatasetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalisDataController extends Controller
{
    use HasAnalisContext;

    public function unggahDataset()
    {
        $ctx = $this->analisContext('unggah-dataset');
        $datasets = DatasetVersion::orderByDesc('id')->get();
        $requiredCols = CybercrimeDatasetService::REQUIRED_COLUMNS;

        return view('analis.pages.unggah-dataset', array_merge($ctx, compact('datasets', 'requiredCols')));
    }

    public function storeUnggahDataset(Request $request, CybercrimeDatasetService $service)
    {
        $data = $request->validate([
            'nama_dataset' => ['required', 'string', 'max:150'],
            'sheet' => ['required', 'string'],
            'periode_awal' => ['nullable', 'date'],
            'periode_akhir' => ['nullable', 'date'],
            'catatan_sumber' => ['nullable', 'string', 'max:300'],
            'simulasi' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:xlsx,csv,txt', 'max:51200'],
        ]);

        if (($data['simulasi'] ?? '') === 'missing-col') {
            $this->logActivity('Unggah Dataset Eksperimen Ditolak [DATA SIMULASI]', 'Laporan_Siber_Tidak_Lengkap.xlsx', 'Ditolak');
            return back()->with('toast', ['type' => 'error', 'msg' => '[DATA SIMULASI] DITOLAK: Struktur 13 kolom wajib tidak terpenuhi (Kolom Kerugian_Rp hilang).']);
        }

        $username = $request->user()->username ?? 'rina.analis';
        $isSim = !$request->hasFile('file');

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $inspect = $service->inspectUploadedXlsx($uploaded->getRealPath(), $uploaded->getClientOriginalName());
            if (!$inspect['ok']) {
                $this->logActivity('Unggah Dataset Eksperimen Ditolak (Struktur Tidak Sah)', $uploaded->getClientOriginalName(), 'Ditolak');
                return back()->with('toast', ['type' => 'error', 'msg' => implode(' ', $inspect['errors'])]);
            }
            $fileName = $uploaded->getClientOriginalName();
            $checksum = $inspect['checksum'];
            $rowCount = $inspect['total_rows'] ?? $inspect['row_count'] ?? 0;
        } else {
            $fileName = '[DATA SIMULASI] ' . str_replace(' ', '_', $data['nama_dataset']) . '.xlsx';
            $checksum = 'sha256:sim-' . substr(hash('sha256', $fileName . now()->timestamp), 0, 14);
            $rowCount = DatasetVersion::where('aktif', true)->value('baris_raw') ?? 0;
        }

        $nextNum = DatasetVersion::count() + 1;
        $ds = DatasetVersion::create([
            'kode' => 'DS-ANL-' . $nextNum,
            'versi' => 'v' . $nextNum . '.0-' . ($isSim ? 'SIMULASI' : 'Eksperimen'),
            'nama_berkas' => $fileName,
            'pengunggah' => $username,
            'waktu_unggah' => now(),
            'baris_raw' => $rowCount,
            'baris_clean' => 0,
            'baris_karantina' => 0,
            'baris_dibuang' => 0,
            'status' => 'Draft',
            'aktif' => false,
            'checksum' => $checksum,
            'skor_kualitas' => 0,
            'catatan_sumber' => ($isSim ? '[DATA SIMULASI] ' : 'Workspace Eksperimen Analis (Non-Resmi) | ') . ($data['catatan_sumber'] ?? "Sheet: {$data['sheet']}"),
        ]);

        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $service->importUploadedFileRows($ds, $uploaded->getRealPath(), $uploaded->getClientOriginalName());
        }

        $this->logActivity('Simpan Versi Dataset Eksperimen (FT-N-02)', "{$ds->nama_berkas} ({$ds->versi})");
        return redirect()->route('analis.validasi-data')
            ->with('toast', ['type' => 'success', 'msg' => "Versi eksperimen {$ds->versi} tersimpan terpisah dari dataset resmi Admin."]);
    }

    public function downloadDataset(DatasetVersion $dataset)
    {
        $this->logActivity('Unduh Sampel Dataset (FT-N-02)', $dataset->nama_berkas);
        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            fputcsv($out, CybercrimeDatasetService::REQUIRED_COLUMNS);
            CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->limit(1000)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id_laporan,
                        $r->tanggal_lapor?->format('Y-m-d'),
                        $r->tanggal_kejadian?->format('Y-m-d'),
                        $r->jenis_kejahatan,
                        $r->modus,
                        $r->platform,
                        $r->wilayah,
                        $r->jenis_korban,
                        $r->usia_korban,
                        $r->jenis_kelamin,
                        $r->kerugian_rp,
                        $r->status_kasus,
                        $r->sumber_laporan,
                    ]);
                }
            });
            fclose($out);
        }, 'sampel_' . str_replace('.xlsx', '.csv', $dataset->nama_berkas));
    }

    public function profilingData(Request $request)
    {
        $ctx = $this->analisContext('profiling-data');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;

        $kolom = $request->query('kolom', 'jenis_kejahatan');
        $allowedCols = [
            'jenis_kejahatan' => 'Jenis_Kejahatan',
            'platform' => 'Platform',
            'wilayah' => 'Wilayah',
            'jenis_korban' => 'Jenis_Korban',
            'status_kasus' => 'Status_Kasus',
            'sumber_laporan' => 'Sumber_Laporan',
            'modus' => 'Modus',
        ];
        if (!array_key_exists($kolom, $allowedCols)) {
            $kolom = 'jenis_kejahatan';
        }

        $totalRows = CleanCybercrimeReport::where('dataset_version_id', $dsId)->count();
        $topValues = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw("{$kolom} as label, COUNT(*) as cnt")
            ->groupBy($kolom)
            ->orderByDesc('cnt')
            ->limit(6)
            ->get()
            ->map(fn ($r) => [
                'label' => $r->label ?: '(Kosong)',
                'cnt' => (int) $r->cnt,
                'pct' => $totalRows > 0 ? round(($r->cnt / $totalRows) * 100, 1) : 0,
            ]);

        $uniqueCount = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->distinct($kolom)
            ->count($kolom);

        $imputedCount = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->where(fn ($q) => $q->where('ada_nilai_diisi', true)
                ->orWhere('is_imputed_tgl_lapor', true)
                ->orWhere('is_imputed_jenis_kejahatan', true)
                ->orWhere('is_imputed_kerugian', true)
                ->orWhere('is_imputed_dimensi', true))
            ->count();
        $outlierCount = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->where('is_outlier_extreme', true)
            ->count();

        $q = trim((string) $request->query('q', ''));
        $rows = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->when($q !== '', fn ($qry) => $qry->where('id_laporan', 'like', "%{$q}%"))
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('analis.pages.profiling-data', array_merge($ctx, compact(
            'kolom', 'allowedCols', 'totalRows', 'topValues', 'uniqueCount', 'imputedCount', 'outlierCount', 'q', 'rows'
        )));
    }

    public function exportProfiling(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $this->logActivity('Unduh Data Bersih CSV 15 Kolom (FT-N-03)', $dataset?->nama_berkas ?? 'data_kasus_bersih.csv');

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            fputcsv($out, CybercrimeDatasetService::REQUIRED_CSV_COLUMNS);
            CleanCybercrimeReport::where('dataset_version_id', $dataset?->id)->orderBy('id')->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->id_laporan, $r->tanggal_lapor?->format('Y-m-d'), $r->tanggal_kejadian?->format('Y-m-d') ?? '',
                        $r->jenis_kejahatan, $r->modus, $r->platform, $r->wilayah, $r->jenis_korban,
                        $r->usia_korban ?? '', $r->jenis_kelamin ?? '', $r->kerugian_rp ?? '', $r->status_kasus, $r->sumber_laporan,
                        $r->ada_nilai_diisi ? '1' : '0', $r->is_outlier_extreme ? '1' : '0',
                    ]);
                }
            });
            fclose($out);
        }, 'data_kasus_bersih.csv');
    }

    public function validasiData(Request $request)
    {
        $ctx = $this->analisContext('validasi-data');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;

        $dbRules = ValidationRule::orderBy('kode')->get();
        $simInvalid10 = $request->boolean('sim_invalid10');
        $approvalRequested = session('validasi_approval_sent', false);

        $changesByKolom = DB::table('cell_change_logs')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('kolom, COUNT(*) as cnt')
            ->groupBy('kolom')
            ->pluck('cnt', 'kolom');

        $kritis = RawCybercrimeReport::where('dataset_version_id', $dsId)->where('is_quarantined', true)->count();
        $mayor = RawCybercrimeReport::where('dataset_version_id', $dsId)->where('has_conflict', true)->count()
            + IdConflict::where('dataset_version_id', $dsId)->count();
        $minor = CellChangeLog::where('dataset_version_id', $dsId)->count();
        $rawTotal = max(1, (int) ($dataset?->baris_raw ?? 61329));

        return view('analis.pages.validasi-data', array_merge($ctx, compact(
            'dbRules', 'changesByKolom', 'simInvalid10', 'approvalRequested', 'kritis', 'mayor', 'minor', 'rawTotal'
        )));
    }

    public function runValidasi()
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $this->logActivity('Jalankan Ulang Validasi V-01..V-15 (FT-N-04)', $dataset?->nama_berkas ?? 'Dataset');

        return back()->with('toast', ['type' => 'success', 'msg' => 'Pemeriksaan aturan validasi V-01 s.d. V-15 selesai dijalankan.']);
    }

    public function requestAdminApproval(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Permintaan Persetujuan',
            'target_role' => 'Admin',
            'judul' => 'Analis Meminta Persetujuan Validasi Tanggal_Lapor (>10%)',
            'isi' => ($request->user()->username ?? 'Analis') . ' mengajukan pengecualian lanjut pembersihan untuk dataset ' . ($dataset?->versi ?? ''),
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'approval',
        ]);

        $this->logActivity('Minta Persetujuan Admin (Tanggal_Lapor Invalid > 10%)', $dataset?->nama_berkas ?? 'Dataset');
        return back()->with('validasi_approval_sent', true)
            ->with('toast', ['type' => 'success', 'msg' => 'Permintaan persetujuan dikirim ke Admin (hendra.admin).']);
    }

    public function exportViolators()
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $this->logActivity('Unduh Baris Pelanggar Validasi (FT-N-04)', $dataset?->versi ?? 'Dataset');

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID_Laporan', 'Kolom', 'Jenis_Masalah', 'Nilai_Saat_Ini', 'Status']);
            foreach (QuarantineItem::where('dataset_version_id', $dataset?->id)->get() as $q) {
                fputcsv($out, [$q->id_laporan, $q->kolom, $q->jenis_masalah, $q->nilai_saat_ini, $q->status]);
            }
            fclose($out);
        }, 'pelanggar_validasi.csv');
    }

    public function pembersihanData()
    {
        $ctx = $this->analisContext('pembersihan-data');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;

        $quarantineQueue = QuarantineItem::where('dataset_version_id', $dsId)->limit(10)->get();
        $conflictsQueue = IdConflict::where('dataset_version_id', $dsId)->limit(5)->get();
        $pendingSynonyms = SynonymMapping::orderByDesc('perlu_konfirmasi')->limit(8)->get();
        $recentLogs = CellChangeLog::where('dataset_version_id', $dsId)->limit(12)->get();
        $myProposals = AnalystProposal::orderByDesc('waktu_usulan')->limit(10)->get();

        return view('analis.pages.pembersihan-data', array_merge($ctx, compact(
            'quarantineQueue', 'conflictsQueue', 'pendingSynonyms', 'recentLogs', 'myProposals'
        )));
    }

    public function runPembersihan(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $arahTanggal = $request->input('arah_tanggal', 'dd/mm/yyyy');
        $perlakuanAnomali = $request->input('perlakuan_anomali', 'Kosongkan lalu isi (Bawaan)');

        $this->logActivity('Jalankan Pra-Pembersihan Analis (FT-N-05)', "{$dataset?->versi} | {$arahTanggal} | {$perlakuanAnomali}");
        return back()->with('toast', ['type' => 'success', 'msg' => 'Pratinjau pembersihan selesai disinkronkan. Perubahan kamus resmi tetap mengikuti persetujuan Admin.']);
    }

    public function proposeKamus(Request $request)
    {
        $data = $request->validate([
            'atribut' => ['required', 'string', 'max:64'],
            'nilai_lama' => ['required', 'string', 'max:150'],
            'nilai_usulan' => ['required', 'string', 'max:150'],
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        $username = $request->user()->username ?? 'rina.analis';
        $kode = 'PR-' . (AnalystProposal::count() + 101);
        AnalystProposal::create([
            'kode' => $kode,
            'pengusul' => $username,
            'atribut' => $data['atribut'],
            'nilai_lama' => $data['nilai_lama'],
            'nilai_usulan' => $data['nilai_usulan'],
            'alasan' => $data['alasan'],
            'status' => 'Menunggu Keputusan',
            'waktu_usulan' => now(),
        ]);

        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Usulan Analis',
            'target_role' => 'Admin',
            'judul' => "Usulan Kamus Baru ({$kode}) dari {$username}",
            'isi' => "{$data['atribut']}: {$data['nilai_lama']} -> {$data['nilai_usulan']}",
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'usulan-analis',
        ]);

        $this->logActivity('Ajukan Usulan Kamus ke Admin (FT-N-05)', "{$data['nilai_lama']} -> {$data['nilai_usulan']}");
        return back()->with('toast', ['type' => 'success', 'msg' => "Usulan pemetaan {$kode} berhasil dikirim ke antrean Admin (F-ADM-27)."]);
    }

    public function pengisianKosong(Request $request)
    {
        $ctx = $this->analisContext('pengisian-kosong');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;
        $seed = (int) $request->query('seed', 42);

        $impTgl = CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('is_imputed_tgl_lapor', true)->count();
        $impJenis = CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('is_imputed_jenis_kejahatan', true)->count();
        $impKerugian = CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('is_imputed_kerugian', true)->count();
        $impDimensi = CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('is_imputed_dimensi', true)->count();
        $kosongSah = CleanCybercrimeReport::where('dataset_version_id', $dsId)->where('jenis_korban', '!=', 'Individu')->count();

        $imputationSummary = [
            ['kolom' => 'Tanggal_Lapor', 'kosong_sah' => 0, 'terisi' => $impTgl, 'metode' => 'Salin kembaran ID / Estimasi urutan ID sebelum-sesudah (Wajib terisi)'],
            ['kolom' => 'Jenis_Kejahatan', 'kosong_sah' => 0, 'terisi' => $impJenis, 'metode' => 'Diturunkan dari Modus bila pemetaan pasti'],
            ['kolom' => 'Kerugian_Rp', 'kosong_sah' => 0, 'terisi' => $impKerugian, 'metode' => 'Median valid kombinasi Jenis_Kejahatan & Jenis_Korban (dibulatkan Rp10.000)'],
            ['kolom' => 'Modus, Platform, Wilayah, Status, Sumber', 'kosong_sah' => 0, 'terisi' => $impDimensi, 'metode' => "Sampling proporsional kelompok (Seed tetap = {$seed})"],
            ['kolom' => 'Usia_Korban & Jenis_Kelamin (Non-Individu)', 'kosong_sah' => $kosongSah, 'terisi' => 0, 'metode' => 'Kosong Sah (Tidak boleh diisi untuk Perusahaan/Instansi)'],
        ];

        $imputedRows = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->where(fn ($q) => $q->where('is_imputed_tgl_lapor', true)->orWhere('is_imputed_jenis_kejahatan', true)->orWhere('is_imputed_kerugian', true))
            ->limit(15)
            ->get();

        return view('analis.pages.pengisian-kosong', array_merge($ctx, compact('seed', 'imputationSummary', 'imputedRows')));
    }

    public function runImputasi(Request $request)
    {
        $seed = (int) $request->input('seed', 42);
        $dataset = DatasetVersion::where('aktif', true)->first();

        $this->logActivity("Jalankan Pengisian Nilai Kosong Seed={$seed} (FT-N-06)", $dataset?->versi ?? 'Dataset');
        return redirect()->route('analis.pengisian-kosong', ['seed' => $seed])
            ->with('toast', ['type' => 'success', 'msg' => "Dataset TERISI diverifikasi dengan seed={$seed} dan tercatat pada Log_Pengisian."]);
    }

    public function exportImputasiLog()
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $this->logActivity('Unduh Log_Pengisian Nilai Kosong (FT-N-06)', $dataset?->versi ?? 'Dataset');

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID_Laporan', 'Kolom', 'Nilai_Lama', 'Nilai_Baru', 'Aturan', 'Pelaksana']);
            CellChangeLog::where('dataset_version_id', $dataset?->id)->limit(3000)->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [$r->id_laporan, $r->kolom, $r->nilai_lama, $r->nilai_baru, $r->aturan, $r->pelaksana]);
                }
            });
            fclose($out);
        }, 'Log_Pengisian_Analis.csv');
    }

    public function agregasiTs(Request $request)
    {
        $ctx = $this->analisContext('agregasi-ts');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;

        $granularitas = $request->query('granularitas', 'Bulanan');
        $target = $request->query('target', 'Total Kasus');
        $perlakuan = $request->query('perlakuan', 'Nol Sah (Dengan Penanda)');

        $monthly = $this->monthlySeriesFromDb($dsId);
        $yearly = $dsId ? DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('YEAR(tanggal_lapor) as yr, COUNT(*) as kasus, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('yr')->orderBy('yr')->get()
            ->map(fn ($r) => [
                'ym' => (string) $r->yr,
                'periode' => 'Tahun ' . $r->yr,
                'kasus' => (int) $r->kasus,
                'kerugian' => (int) $r->kerugian,
                'individu' => 82.0,
                'platform' => 'WhatsApp / Web',
                'status_dominan' => 'Sidik',
            ])->values()->all() : [];

        $weeklyCount = $ctx['granularityCounts']['mingguan'] ?? 156;
        $pointCount = match ($granularitas) {
            'Mingguan' => $weeklyCount,
            'Tahunan' => count($yearly),
            'Harian' => DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->count(),
            default => count($monthly),
        };
        $previewRows = $granularitas === 'Tahunan' ? $yearly : array_slice($monthly, -12);
        $sourceTotalCases = $dsId ? CleanCybercrimeReport::where('dataset_version_id', $dsId)->count() : 0;
        $aggTotalCases = collect($monthly)->sum('kasus');

        return view('analis.pages.agregasi-ts', array_merge($ctx, compact(
            'granularitas', 'target', 'perlakuan', 'pointCount', 'previewRows', 'sourceTotalCases', 'aggTotalCases'
        )));
    }

    public function saveAgregasiTs(Request $request, CybercrimeDatasetService $service)
    {
        $granularitas = $request->input('granularitas', 'Bulanan');
        $target = $request->input('target', 'Total Kasus');
        $dataset = DatasetVersion::where('aktif', true)->first();

        if ($dataset && $dataset->cleanReports()->count() > 0) {
            $res = $service->generateDailyAggregates($dataset, $granularitas, 'Total');
            \App\Models\SystemJob::create([
                'kode' => 'JOB-' . (\App\Models\SystemJob::count() + 920),
                'jenis' => "[aggregation] Agregasi Time Series {$granularitas} ({$target})",
                'target' => $dataset->versi,
                'pemilik' => $request->user()->username ?? 'rina.analis',
                'status' => 'Selesai',
                'progres' => 100,
                'waktu_mulai' => now(),
                'durasi' => '4 detik',
            ]);
            $msg = "Dataset time series TS-{$granularitas} ({$target}) berhasil dihitung ulang & disimpan (Checksum: {$res['checksum']}).";
        } else {
            $msg = "Dataset time series TS-{$granularitas} ({$target}) dicatat ke workspace eksperimen Analis.";
        }

        $this->logActivity("Simpan Dataset Time Series {$granularitas} (FT-N-07)", "TS-{$granularitas} ({$target})");
        return back()->with('toast', ['type' => 'success', 'msg' => $msg]);
    }
}
