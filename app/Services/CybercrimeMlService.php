<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\DatasetVersion;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class CybercrimeMlService
{
    private string $pythonBin;
    private string $scriptPath;

    public function __construct()
    {
        $this->pythonBin = 'python';
        $this->scriptPath = base_path('ml/cybercrime_ml.py');
    }

    /**
     * Bangun deret waktu agregat resmi dari DB berdasarkan Tanggal_Lapor.
     * Target 'case_count' dan 'kerugian_rp' terpisah secara tegas.
     */
    public function buildTimeSeries(?int $datasetId, string $granularitas = 'Bulanan', string $targetType = 'case_count', ?string $dimensiCol = null, ?string $dimensiVal = null): array
    {
        if (!$datasetId) {
            $datasetId = DatasetVersion::where('aktif', true)->value('id') ?? DatasetVersion::value('id');
        }
        if (!$datasetId) {
            return [];
        }

        $periodExpr = match ($granularitas) {
            'Harian' => "DATE_FORMAT(tanggal_lapor, '%Y-%m-%d')",
            'Mingguan' => "DATE_FORMAT(tanggal_lapor, '%x-W%v')",
            'Tahunan' => "DATE_FORMAT(tanggal_lapor, '%Y')",
            default => "DATE_FORMAT(tanggal_lapor, '%Y-%m')",
        };

        $targetExpr = $targetType === 'kerugian_rp'
            ? 'COALESCE(SUM(kerugian_rp), 0)'
            : 'COUNT(*)';

        $allowedCols = ['jenis_kejahatan', 'wilayah', 'platform', 'sumber_laporan', 'jenis_korban'];
        $query = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $datasetId)
            ->when($targetType === 'kerugian_rp', fn ($q) => $q->where('outlier_excluded', false))
            ->when($dimensiCol && in_array($dimensiCol, $allowedCols, true) && $dimensiVal && $dimensiVal !== 'Semua', function ($q) use ($dimensiCol, $dimensiVal) {
                $q->where($dimensiCol, $dimensiVal);
            });

        if ($granularitas === 'Mingguan') {
            // Buang minggu terpotong (< 7 hari kalender dalam minggu ISO tersebut)
            $rows = $query
                ->selectRaw("{$periodExpr} as ym, {$targetExpr} as target, COUNT(DISTINCT tanggal_lapor) as day_cnt, MIN(tanggal_lapor) as min_d, MAX(tanggal_lapor) as max_d")
                ->groupBy('ym')
                ->havingRaw('day_cnt >= 6')
                ->orderBy('ym')
                ->get();
        } else {
            $rows = $query
                ->selectRaw("{$periodExpr} as ym, {$targetExpr} as target")
                ->groupBy('ym')
                ->orderBy('ym')
                ->get();
        }

        // Tandai periode yang memiliki celah hari kosong (ada_celah_data / date_gaps)
        $gapLookup = [];
        $gapRows = DB::table('date_gaps')->where('dataset_version_id', $datasetId)->get();
        foreach ($gapRows as $g) {
            $gd = \Carbon\Carbon::parse($g->tanggal_awal);
            $gend = \Carbon\Carbon::parse($g->tanggal_akhir);
            while ($gd->lte($gend)) {
                $gapLookup[$gd->format('Y-m-d')] = 1;
                $gapLookup[$gd->format('Y-m')] = 1;
                $gapLookup[$gd->format('o-\WW')] = 1;
                $gd->addDay();
            }
        }

        // Kalender event hanya dipakai sebagai indikator yang diketahui sebelum periode berjalan
        $events = CalendarEvent::all();
        $eventMonths = [];
        foreach ($events as $ev) {
            $cur = $ev->tanggal_awal->copy()->startOfMonth();
            $end = $ev->tanggal_akhir->copy()->endOfMonth();
            while ($cur->lte($end)) {
                $eventMonths[$cur->format('Y-m')] = 1;
                if ($granularitas === 'Harian') {
                    $d = $ev->tanggal_awal->copy();
                    while ($d->lte($ev->tanggal_akhir)) {
                        $eventMonths[$d->format('Y-m-d')] = 1;
                        $d->addDay();
                    }
                    break;
                }
                $cur->addMonth();
            }
        }

        return $rows->map(fn ($r) => [
            'ym' => (string) $r->ym,
            'target' => (float) $r->target,
            'event_flag' => $eventMonths[(string) $r->ym] ?? ($eventMonths[substr((string) $r->ym, 0, 7)] ?? 0),
            'has_gap' => ($granularitas === 'Harian' || $granularitas === 'Mingguan') ? ($gapLookup[(string) $r->ym] ?? 0) : 0,
        ])->values()->all();
    }

    public function runPython(array $payload): array
    {
        $env = array_merge($_ENV, getenv() ?: []);
        foreach (['SystemRoot', 'SYSTEMROOT', 'WINDIR', 'COMSPEC', 'TEMP', 'TMP', 'PATH', 'Path', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $k) {
            $val = getenv($k);
            if ($val !== false && $val !== '') {
                $env[$k] = $val;
            }
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = $env['SystemRoot'] ?? ($env['SYSTEMROOT'] ?? 'C:\\Windows');
            $env['SYSTEMROOT'] = $env['SystemRoot'];
            $env['WINDIR'] = $env['WINDIR'] ?? $env['SystemRoot'];
            $env['COMSPEC'] = $env['COMSPEC'] ?? ($env['SystemRoot'] . '\\System32\\cmd.exe');
        }

        $process = new Process([$this->pythonBin, $this->scriptPath], base_path(), $env, json_encode($payload), 120);
        $process->run();

        $out = trim($process->getOutput());
        if (!$process->isSuccessful() || $out === '') {
            return [
                'ok' => false,
                'error' => trim($process->getErrorOutput()) ?: 'Proses Python ML gagal dijalankan.',
            ];
        }

        $decoded = json_decode($out, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'error' => 'Keluaran JSON engine Python ML tidak valid.'];
        }
        return $decoded;
    }

    public function computeEda(array $series): array
    {
        return $this->runPython([
            'command' => 'eda',
            'series' => $series,
        ]);
    }

    public function trainExperiment(array $params): array
    {
        $payload = array_merge(['command' => 'train'], $params);
        return $this->runPython($payload);
    }

    public function evaluateTest(string $artifactPath, string $mode = 'walk-forward'): array
    {
        return $this->runPython([
            'command' => 'evaluate_test',
            'artifact_path' => $artifactPath,
            'mode' => $mode,
        ]);
    }

    public function generateForecast(string $rfArtifactPath, ?string $lrArtifactPath, int $horizon, string $granularitas = 'Bulanan'): array
    {
        return $this->runPython([
            'command' => 'forecast',
            'rf_artifact_path' => $rfArtifactPath,
            'lr_artifact_path' => $lrArtifactPath,
            'horizon' => $horizon,
            'granularitas' => $granularitas,
        ]);
    }

    public function runYearlyAnalysis(array $series, int $startYear = 2027, int $horizon = 6): array
    {
        return $this->runPython([
            'command' => 'yearly_analysis',
            'series' => $series,
            'start_year' => $startYear,
            'horizon' => $horizon,
        ]);
    }

    public function runProjectionScenarios(array $series, int $startYear = 2026, int $endYear = 2035): array
    {
        return $this->runPython([
            'command' => 'projection_scenarios',
            'series' => $series,
            'start_year' => $startYear,
            'end_year' => $endYear,
        ]);
    }

    public function runWomPipeline(?int $datasetId, int $startYear = 2026, int $endYear = 2035, int $seed = 42): array
    {
        if (!$datasetId) {
            $datasetId = DatasetVersion::where('aktif', true)->value('id') ?? DatasetVersion::value('id');
        }
        $dailySeries = $this->buildTimeSeries($datasetId, 'Harian', 'case_count');
        $yearlySeries = $this->buildTimeSeries($datasetId, 'Tahunan', 'case_count');

        $gapDates = [];
        if ($datasetId) {
            $gapRows = DB::table('date_gaps')->where('dataset_version_id', $datasetId)->get();
            foreach ($gapRows as $g) {
                $cur = \Carbon\Carbon::parse($g->tanggal_awal);
                $end = \Carbon\Carbon::parse($g->tanggal_akhir);
                while ($cur->lte($end)) {
                    $gapDates[] = $cur->format('Y-m-d');
                    $cur->addDay();
                }
            }
        }

        $env = array_merge($_ENV, getenv() ?: []);
        foreach (['SystemRoot', 'SYSTEMROOT', 'WINDIR', 'COMSPEC', 'TEMP', 'TMP', 'PATH', 'Path', 'USERPROFILE', 'APPDATA', 'LOCALAPPDATA'] as $k) {
            $val = getenv($k);
            if ($val !== false && $val !== '') {
                $env[$k] = $val;
            }
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = $env['SystemRoot'] ?? ($env['SYSTEMROOT'] ?? 'C:\\Windows');
            $env['SYSTEMROOT'] = $env['SystemRoot'];
            $env['WINDIR'] = $env['WINDIR'] ?? $env['SystemRoot'];
            $env['COMSPEC'] = $env['COMSPEC'] ?? ($env['SystemRoot'] . '\\System32\\cmd.exe');
        }

        $payload = [
            'command' => 'wom_pipeline',
            'daily_series' => $dailySeries,
            'gap_dates' => array_values(array_unique($gapDates)),
            'yearly_series' => $yearlySeries,
            'start_year' => $startYear,
            'end_year' => $endYear,
            'seed' => $seed,
        ];

        $process = new Process([$this->pythonBin, $this->scriptPath], base_path(), $env, json_encode($payload), 180);
        $process->run();

        $out = trim($process->getOutput());
        if (!$process->isSuccessful() || $out === '') {
            return ['ok' => false, 'error' => trim($process->getErrorOutput()) ?: 'Pipeline WOM ML gagal dijalankan.'];
        }
        $decoded = json_decode($out, true);
        return is_array($decoded) ? $decoded : ['ok' => false, 'error' => 'JSON output WOM tidak valid.'];
    }

    /**
     * Hasilkan daftar minggu konsisten per bulan (Januari-Desember) untuk tahun tertentu.
     * Menangani minggu parsial di awal/akhir bulan (Senin-Minggu terpotong pada batas bulan).
     */
    public function buildCalendarWeeksForYear(int $year): array
    {
        $indoMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $weeks = [];
        for ($month = 1; $month <= 12; $month++) {
            $cursor = \Carbon\Carbon::create($year, $month, 1)->startOfDay();
            $monthEnd = $cursor->copy()->endOfMonth()->startOfDay();
            $weekNumInMonth = 1;
            while ($cursor->lte($monthEnd)) {
                $weekStart = $cursor->copy();
                // Minggu berakhir di hari Minggu atau akhir bulan (menangani minggu parsial)
                $daysToSunday = (7 - $weekStart->dayOfWeekIso);
                $weekEnd = $weekStart->copy()->addDays($daysToSunday);
                if ($weekEnd->gt($monthEnd)) {
                    $weekEnd = $monthEnd->copy();
                }
                $isPartial = ($weekStart->diffInDays($weekEnd) + 1) < 7;
                $weeks[] = [
                    'tahun' => $year,
                    'bulan_num' => $month,
                    'bulan' => $indoMonths[$month],
                    'nomor_minggu' => $weekNumInMonth,
                    'tanggal_awal' => $weekStart->format('Y-m-d'),
                    'tanggal_akhir' => $weekEnd->format('Y-m-d'),
                    'minggu_parsial' => $isPartial,
                    'hari_cakupan' => $weekStart->diffInDays($weekEnd) + 1,
                ];
                $cursor = $weekEnd->copy()->addDay();
                $weekNumInMonth++;
            }
        }
        return $weeks;
    }
}
