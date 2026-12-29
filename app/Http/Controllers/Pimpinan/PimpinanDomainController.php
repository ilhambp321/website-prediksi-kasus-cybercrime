<?php

namespace App\Http\Controllers\Pimpinan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pimpinan\Concerns\HasPimpinanContext;
use App\Services\AnalyticsVisualizationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PimpinanDomainController extends Controller
{
    use HasPimpinanContext;

    public function jenisKejahatan(Request $request)
    {
        $ctx = $this->pimpinanContext('jenis-kejahatan');
        $dsId = $ctx['activeDataset']?->id;

        $totalKasus = max(1, DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->count());
        $rows = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('jenis_kejahatan, COUNT(*) as jumlah, COALESCE(SUM(kerugian_rp), 0) as total_kerugian, COALESCE(AVG(kerugian_rp), 0) as rata_kerugian')
            ->groupBy('jenis_kejahatan')
            ->orderByDesc('jumlah')
            ->get();

        $topModusByCrime = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('jenis_kejahatan, modus, COUNT(*) as cnt')
            ->groupBy('jenis_kejahatan', 'modus')
            ->orderByDesc('cnt')
            ->get()->groupBy('jenis_kejahatan')->map(fn ($g) => $g->first()?->modus ?? '-');

        $topPlatformByCrime = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('jenis_kejahatan, platform, COUNT(*) as cnt')
            ->groupBy('jenis_kejahatan', 'platform')
            ->orderByDesc('cnt')
            ->get()->groupBy('jenis_kejahatan')->map(fn ($g) => $g->first()?->platform ?? '-');

        $publishedDim = \App\Models\AnalystPrediction::where('status', 'DIPUBLIKASI')->get();
        $crimes = $rows->map(function ($r) use ($totalKasus, $topModusByCrime, $topPlatformByCrime, $publishedDim) {
            $pct = round(($r->jumlah / $totalKasus) * 100, 1);
            $matchedPub = $publishedDim->first(fn ($p) => str_contains((string) $p->judul, (string) $r->jenis_kejahatan));
            $predVal = $matchedPub?->rows_json[0]['rf'] ?? null;
            return [
                'jenis' => $r->jenis_kejahatan,
                'jumlah' => (int) $r->jumlah,
                'proporsi' => $pct,
                'total_kerugian' => (int) $r->total_kerugian,
                'rata_kerugian' => (int) round($r->rata_kerugian),
                'modus_utama' => $topModusByCrime[$r->jenis_kejahatan] ?? '-',
                'platform_dominan' => $topPlatformByCrime[$r->jenis_kejahatan] ?? '-',
                'pred_jan' => $predVal,
            ];
        })->values();

        $cmpA = $crimes->firstWhere('jenis', $request->query('cmp_a')) ?? $crimes->first();
        $cmpB = $crimes->firstWhere('jenis', $request->query('cmp_b')) ?? $crimes->skip(1)->first() ?? $cmpA;

        return view('pimpinan.pages.jenis-kejahatan', array_merge($ctx, compact('crimes', 'cmpA', 'cmpB')));
    }

    public function wilayah(Request $request, AnalyticsVisualizationService $viz)
    {
        $ctx = $this->pimpinanContext('wilayah');
        $dsId = $ctx['activeDataset']?->id;
        $vizData = $viz->buildVisualData($dsId);
        $metric = $request->query('metric', 'kasus');

        $publishedProv = \App\Models\AnalystPrediction::where('status', 'DIPUBLIKASI')->get();
        $regions = collect($vizData['regionMapData'])->map(function ($r) use ($publishedProv) {
            $matchedPub = $publishedProv->first(fn ($p) => str_contains((string) $p->judul, (string) $r['wilayah']));
            return array_merge($r, [
                'pred_jan' => $matchedPub?->rows_json[0]['rf'] ?? null,
                'tersedia' => true,
            ]);
        });

        // Cakupan data hanya 14 provinsi dalam data_kasus_bersih.csv; provinsi lainnya bertanda "Tidak ada data"
        $allProvincesTable = $regions;

        return view('pimpinan.pages.wilayah', array_merge($ctx, $vizData, [
            'metric' => $metric,
            'regions' => $regions,
            'allProvincesTable' => $allProvincesTable,
        ]));
    }

    public function platformModus(Request $request)
    {
        $ctx = $this->pimpinanContext('platform-modus');
        $dsId = $ctx['activeDataset']?->id;
        $platformFilter = $request->query('platform', 'Semua');

        $topPlatforms = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('platform, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('platform')
            ->orderByDesc('total')
            ->get();

        $totalKasus = max(1, $topPlatforms->sum('total'));

        $topModuses = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->when($platformFilter !== 'Semua', fn ($q) => $q->where('platform', $platformFilter))
            ->selectRaw('modus, platform, COUNT(*) as total')
            ->groupBy('modus', 'platform')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'modus' => $r->modus,
                'platform' => $r->platform,
                'total' => (int) $r->total,
                'proporsi' => round(($r->total / $totalKasus) * 100, 1),
            ]);

        $crimeTypes = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->distinct()->orderBy('jenis_kejahatan')->pluck('jenis_kejahatan')->toArray();

        $matrixRaw = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('platform, jenis_kejahatan, COUNT(*) as cnt')
            ->groupBy('platform', 'jenis_kejahatan')
            ->get();

        $heatmap = [];
        foreach ($topPlatforms->take(7) as $plat) {
            $rowVals = [];
            foreach ($crimeTypes as $ct) {
                $match = $matrixRaw->first(fn ($m) => $m->platform === $plat->platform && $m->jenis_kejahatan === $ct);
                $rowVals[$ct] = (int) ($match?->cnt ?? 0);
            }
            $heatmap[] = ['platform' => $plat->platform, 'values' => $rowVals];
        }

        return view('pimpinan.pages.platform-modus', array_merge($ctx, compact(
            'platformFilter', 'topPlatforms', 'topModuses', 'crimeTypes', 'heatmap'
        )));
    }

    public function profilKorban(Request $request)
    {
        $ctx = $this->pimpinanContext('profil-korban');
        $dsId = $ctx['activeDataset']?->id;
        $jenisFilter = $request->query('jenis', 'Semua');

        $base = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->when($jenisFilter !== 'Semua', fn ($q) => $q->where('jenis_kejahatan', $jenisFilter));

        $totalKasus = max(1, (clone $base)->count());

        $victimGroups = (clone $base)
            ->selectRaw('jenis_korban, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('jenis_korban')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'kelompok' => $r->jenis_korban,
                'total' => (int) $r->total,
                'pct' => round(($r->total / $totalKasus) * 100, 1),
                'kerugian' => (int) $r->kerugian,
                'rata_kerugian' => $r->total > 0 ? (int) round($r->kerugian / $r->total) : 0,
            ]);

        $indivQuery = (clone $base)->where('jenis_korban', 'Individu');
        $indivTotal = max(1, (clone $indivQuery)->count());

        $ageBrackets = [
            ['label' => '15 - 24 Tahun (Gen Z)', 'min' => 15, 'max' => 24],
            ['label' => '25 - 34 Tahun (Milenial Awal)', 'min' => 25, 'max' => 34],
            ['label' => '35 - 44 Tahun (Milenial Akhir)', 'min' => 35, 'max' => 44],
            ['label' => '45 - 54 Tahun', 'min' => 45, 'max' => 54],
            ['label' => '55 - 90 Tahun (Lansia)', 'min' => 55, 'max' => 90],
        ];
        $ageDist = [];
        foreach ($ageBrackets as $b) {
            $cnt = (clone $indivQuery)->whereBetween('usia_korban', [$b['min'], $b['max']])->count();
            $ageDist[] = ['grup' => $b['label'], 'jml' => $cnt, 'pct' => round(($cnt / $indivTotal) * 100, 1)];
        }
        $ageNull = (clone $indivQuery)->whereNull('usia_korban')->count();
        $ageDist[] = ['grup' => 'Tidak Diketahui (Kosong)', 'jml' => $ageNull, 'pct' => round(($ageNull / $indivTotal) * 100, 1)];

        $genderDist = (clone $indivQuery)
            ->selectRaw("COALESCE(jenis_kelamin, 'Tidak Diketahui') as jk, COUNT(*) as total")
            ->groupBy('jk')
            ->get()
            ->map(fn ($r) => [
                'jk' => $r->jk,
                'total' => (int) $r->total,
                'pct' => round(($r->total / $indivTotal) * 100, 1),
            ]);

        $crimeTypes = DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->distinct()->orderBy('jenis_kejahatan')->pluck('jenis_kejahatan');

        return view('pimpinan.pages.profil-korban', array_merge($ctx, compact(
            'jenisFilter', 'crimeTypes', 'victimGroups', 'ageDist', 'genderDist'
        )));
    }

    public function kerugian()
    {
        $ctx = $this->pimpinanContext('kerugian');
        $dsId = $ctx['activeDataset']?->id;

        $stats = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereNotNull('kerugian_rp')
            ->selectRaw('COUNT(*) as total_cnt, COALESCE(SUM(kerugian_rp), 0) as total_loss, COALESCE(AVG(kerugian_rp), 0) as avg_loss')
            ->first();

        $statsNoOutlier = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereNotNull('kerugian_rp')
            ->where('is_outlier_extreme', false)
            ->selectRaw('COUNT(*) as total_cnt, COALESCE(SUM(kerugian_rp), 0) as total_loss, COALESCE(AVG(kerugian_rp), 0) as avg_loss')
            ->first();

        $outlierSummary = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->where('is_outlier_extreme', true)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(kerugian_rp), 0) as total_loss')
            ->first();

        $calcMedian = function (bool $excludeOutliers) use ($dsId): int {
            $q = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $dsId)
                ->whereNotNull('kerugian_rp')
                ->when($excludeOutliers, fn ($qry) => $qry->where('is_outlier_extreme', false));
            $cnt = $q->count();
            if ($cnt === 0) {
                return 0;
            }
            $val = $q->orderBy('kerugian_rp')->offset((int) floor($cnt / 2))->limit(1)->value('kerugian_rp');
            return (int) ($val ?? 0);
        };
        $medianAll = $calcMedian(false);
        $medianNoOutlier = $calcMedian(true);

        $totalCnt = max(1, (int) ($stats->total_cnt ?? 0));
        $buckets = [
            ['skala' => 'Nilai Kosong (Belum Tercatat)', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->whereNull('kerugian_rp')->count()],
            ['skala' => 'Kerugian Rp 0 (Tanpa Kerugian Materiil)', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->where('kerugian_rp', '=', 0)->count()],
            ['skala' => 'Rp 1 - Rp 10.000.000', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->whereBetween('kerugian_rp', [1, 10000000])->count()],
            ['skala' => 'Rp 10.000.001 - Rp 50.000.000', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->whereBetween('kerugian_rp', [10000001, 50000000])->count()],
            ['skala' => 'Rp 50.000.001 - Rp 500.000.000', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->whereBetween('kerugian_rp', [50000001, 500000000])->count()],
            ['skala' => 'Kerugian Besar (> Rp 500.000.000 - Termasuk 80 Outlier)', 'cnt' => DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->where('kerugian_rp', '>', 500000000)->count()],
        ];
        foreach ($buckets as &$b) {
            $b['pct'] = round(($b['cnt'] / $totalCnt) * 100, 1);
        }

        $lossByCrime = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereNotNull('kerugian_rp')
            ->selectRaw('jenis_kejahatan, COUNT(*) as cnt, COALESCE(SUM(kerugian_rp), 0) as total_loss, COALESCE(SUM(CASE WHEN is_outlier_extreme = 0 THEN kerugian_rp ELSE 0 END), 0) as loss_no_outlier')
            ->groupBy('jenis_kejahatan')
            ->orderByDesc('total_loss')
            ->get();

        return view('pimpinan.pages.kerugian', array_merge($ctx, compact(
            'stats', 'statsNoOutlier', 'outlierSummary', 'medianAll', 'medianNoOutlier', 'buckets', 'lossByCrime'
        )));
    }

    public function exportKerugian()
    {
        $dsId = $this->pimpinanContext('kerugian')['activeDataset']?->id;
        $this->logAudit('Unduh Tabel Statistik Kerugian (FT-P-08)', 'Statistik Agregat Kerugian');

        $rows = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('jenis_kejahatan, COUNT(*) as jumlah_kasus, COALESCE(SUM(kerugian_rp), 0) as total_kerugian, COALESCE(AVG(kerugian_rp), 0) as rata_kerugian')
            ->groupBy('jenis_kejahatan')
            ->orderByDesc('total_kerugian')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Jenis_Kejahatan', 'Jumlah_Kasus', 'Total_Kerugian_Rp', 'Rata_Rata_Kerugian_Rp']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->jenis_kejahatan, $r->jumlah_kasus, $r->total_kerugian, round($r->rata_kerugian)]);
            }
            fclose($out);
        }, 'statistik_kerugian_agregat.csv');
    }

    public function statusKanal()
    {
        $ctx = $this->pimpinanContext('status-kanal');
        $dsId = $ctx['activeDataset']?->id;

        $totalKasus = max(1, DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->count());
        $statuses = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('status_kasus, COUNT(*) as total')
            ->groupBy('status_kasus')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'status' => $r->status_kasus,
                'total' => (int) $r->total,
                'pct' => round(($r->total / $totalKasus) * 100, 1),
            ]);

        $kanals = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('sumber_laporan, COUNT(*) as total')
            ->groupBy('sumber_laporan')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'kanal' => $r->sumber_laporan,
                'total' => (int) $r->total,
                'pct' => round(($r->total / $totalKasus) * 100, 1),
            ]);

        $avgLagRaw = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereNotNull('tanggal_kejadian')
            ->selectRaw('AVG(DATEDIFF(tanggal_lapor, tanggal_kejadian)) as avg_days')
            ->value('avg_days');
        $avgLagDays = $avgLagRaw !== null ? round((float) $avgLagRaw, 1) : null;

        return view('pimpinan.pages.status-kanal', array_merge($ctx, compact('totalKasus', 'statuses', 'kanals', 'avgLagDays')));
    }
}
