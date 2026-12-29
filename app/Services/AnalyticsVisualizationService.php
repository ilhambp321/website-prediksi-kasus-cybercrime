<?php

namespace App\Services;

use App\Models\AnalystPrediction;
use Illuminate\Support\Facades\DB;

class AnalyticsVisualizationService
{
    public const PROVINCE_COORDS = [
        'DKI Jakarta' => [-6.2088, 106.8456],
        'Jawa Barat' => [-6.9175, 107.6191],
        'Jawa Timur' => [-7.2575, 112.7521],
        'Jawa Tengah' => [-7.0051, 110.4381],
        'Sumatera Utara' => [3.5952, 98.6722],
        'Banten' => [-6.1200, 106.1503],
        'Sulawesi Selatan' => [-5.1477, 119.4327],
        'Kalimantan Timur' => [-0.5022, 117.1536],
        'Sumatera Selatan' => [-2.9761, 104.7754],
        'Bali' => [-8.4095, 115.1889],
        'Nusa Tenggara Barat' => [-8.5833, 116.1167],
        'Lampung' => [-5.4292, 105.2610],
        'DI Yogyakarta' => [-7.7956, 110.3695],
        'Riau' => [0.5071, 101.4478],
    ];

    private function applyFilters($query, array $filter)
    {
        $periode = $filter['periode'] ?? 'Semua';
        if ($periode === '2025') {
            $query->whereBetween('tanggal_lapor', ['2025-01-01', '2025-12-31']);
        } elseif ($periode === '2024') {
            $query->whereBetween('tanggal_lapor', ['2024-01-01', '2024-12-31']);
        } elseif ($periode === '2023') {
            $query->whereBetween('tanggal_lapor', ['2023-01-01', '2023-12-31']);
        } elseif ($periode === 'Q4-2025') {
            $query->whereBetween('tanggal_lapor', ['2025-10-01', '2025-12-31']);
        }

        foreach (['jenis_kejahatan', 'wilayah', 'platform', 'jenis_korban'] as $col) {
            if (!empty($filter[$col]) && $filter[$col] !== 'Semua') {
                $query->where($col, $filter[$col]);
            }
        }

        return $query;
    }

    public function buildVisualData(?int $dsId, array $filter = [], int $forecastYear = 2026): array
    {
        $pubSvc = app(PublishedForecastService::class);
        $forecastYears = [2026];
        $forecastYear = 2026;

        $base = fn () => $this->applyFilters(
            DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId),
            $filter
        );

        $totalKasus = (int) $base()->count();
        $totalKerugian = (int) $base()->where('outlier_excluded', false)->sum('kerugian_rp');

        $monthlyRows = $base()
            ->selectRaw("DATE_FORMAT(tanggal_lapor, '%Y-%m') as ym, COUNT(*) as total, COALESCE(SUM(CASE WHEN outlier_excluded = 0 THEN kerugian_rp ELSE 0 END), 0) as kerugian")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $indoMonths = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'];
        $trendAll = [];

        foreach ($monthlyRows as $row) {
            [$yr, $mo] = explode('-', $row->ym);
            $lbl = ($indoMonths[$mo] ?? $mo) . ' ' . $yr;
            $val = (int) $row->total;
            $loss = (int) $row->kerugian;
            $trendAll[] = [
                'ym' => $row->ym,
                'bulan' => $lbl,
                'aktual' => $val,
                'prediksi' => null,
                'kerugian_miliar' => round($loss / 1000000000, 2),
                'prediksi_kerugian_miliar' => null,
            ];
        }

        // Ambil forecast horizon wajar (3-6 bulan) HANYA dari publikasi resmi Analis
        $hasDimensionSlice = !empty(array_filter(['jenis_kejahatan', 'wilayah', 'platform', 'jenis_korban'], fn ($k) => !empty($filter[$k]) && $filter[$k] !== 'Semua'));
        if (!$hasDimensionSlice) {
            $publishedPred = $pubSvc->latestPublishedPrediction();
            $publishedBatch = $pubSvc->latestPublishedBatch();
            $forecastHorizon = $pubSvc->getPublishedMonthlyHorizon($publishedBatch, $publishedPred);
            $avgLossPerCase = $totalKasus > 0 ? ($totalKerugian / $totalKasus) : 0;
            foreach ($forecastHorizon as $pr) {
                $lrOrRfVal = (int) ($pr['lr'] ?? $pr['rf'] ?? 0);
                $trendAll[] = [
                    'ym' => $pr['periode'],
                    'bulan' => $pr['periode'] . ' (Forecast Eksp.)',
                    'aktual' => null,
                    'prediksi' => $lrOrRfVal,
                    'kerugian_miliar' => null,
                    'prediksi_kerugian_miliar' => round(($lrOrRfVal * $avgLossPerCase) / 1000000000, 2),
                ];
            }
        }

        $crimeDist = $base()
            ->selectRaw('jenis_kejahatan, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('jenis_kejahatan')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => [
                'label' => $r->jenis_kejahatan,
                'total' => (int) $r->total,
                'pct' => $totalKasus > 0 ? round(($r->total / $totalKasus) * 100, 1) : 0,
                'kerugian_miliar' => round($r->kerugian / 1000000000, 2),
            ]);

        $platformDist = $base()
            ->selectRaw('platform, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('platform')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'label' => $r->platform,
                'total' => (int) $r->total,
                'kerugian_miliar' => round($r->kerugian / 1000000000, 2),
            ]);

        $allRegions = $base()
            ->selectRaw('wilayah, COUNT(*) as total, COALESCE(SUM(kerugian_rp), 0) as kerugian')
            ->groupBy('wilayah')
            ->orderByDesc('total')
            ->get();

        $topCrimeByRegion = $base()
            ->selectRaw('wilayah, jenis_kejahatan, COUNT(*) as cnt')
            ->groupBy('wilayah', 'jenis_kejahatan')
            ->orderByDesc('cnt')
            ->get()
            ->groupBy('wilayah')
            ->map(fn ($rows) => $rows->first()?->jenis_kejahatan ?? '-');

        $regionMapData = $allRegions->map(function ($r) use ($totalKasus, $topCrimeByRegion) {
            [$lat, $lng] = self::PROVINCE_COORDS[$r->wilayah] ?? [-2.5489, 118.0149];
            $total = (int) $r->total;
            $pct = $totalKasus > 0 ? round(($total / $totalKasus) * 100, 1) : 0;
            $level = $pct >= 10.0 ? 'Tinggi' : ($pct >= 5.0 ? 'Sedang' : 'Rendah');

            return [
                'wilayah' => $r->wilayah,
                'total' => $total,
                'pct' => $totalKasus > 0 ? round(($total / $totalKasus) * 100, 1) : 0,
                'kerugian_rp' => (int) $r->kerugian,
                'kerugian_miliar' => round($r->kerugian / 1000000000, 2),
                'top_crime' => $topCrimeByRegion[$r->wilayah] ?? '-',
                'lat' => $lat,
                'lng' => $lng,
                'level' => $level,
            ];
        })->values();

        $victimDist = $base()
            ->selectRaw('jenis_korban, COUNT(*) as total')
            ->groupBy('jenis_korban')
            ->orderByDesc('total')
            ->get();

        $statusDist = $base()
            ->selectRaw('status_kasus, COUNT(*) as total')
            ->groupBy('status_kasus')
            ->orderByDesc('total')
            ->get();

        $sourceDist = $base()
            ->selectRaw('sumber_laporan, COUNT(*) as total')
            ->groupBy('sumber_laporan')
            ->orderByDesc('total')
            ->get();

        return [
            'totalKasus' => $totalKasus,
            'totalKerugian' => $totalKerugian,
            'trendSeries' => array_slice($trendAll, -18),
            'trendAll' => $trendAll,
            'forecastYear' => $forecastYear,
            'forecastYears' => $forecastYears,
            'crimeDist' => $crimeDist,
            'platformDist' => $platformDist,
            'regionMapData' => $regionMapData,
            'topRegions' => $allRegions->take(5),
            'victimDist' => $victimDist,
            'statusDist' => $statusDist,
            'sourceDist' => $sourceDist,
        ];
    }
}
