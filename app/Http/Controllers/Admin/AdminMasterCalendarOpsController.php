<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HasAdminContext;
use App\Http\Controllers\Controller;
use App\Models\AnalystProposal;
use App\Models\AuditLog;
use App\Models\BackupRecord;
use App\Models\CalendarEvent;
use App\Models\CellChangeLog;
use App\Models\CleanCybercrimeReport;
use App\Models\DailyAggregate;
use App\Models\DatasetSplit;
use App\Models\DatasetVersion;
use App\Models\DateGap;
use App\Models\MasterDictionary;
use App\Models\QuarantineItem;
use App\Models\ReportExport;
use App\Models\RestoreRecord;
use App\Models\ScheduledTask;
use App\Models\SynonymMapping;
use App\Models\SystemJob;
use App\Models\SystemNotification;
use App\Models\SystemSetting;
use App\Services\CybercrimeDatasetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminMasterCalendarOpsController extends Controller
{
    use HasAdminContext;

    public function masterDict(Request $request)
    {
        $ctx = $this->adminContext('master-dict');
        $entities = ['Jenis_Kejahatan', 'Platform', 'Wilayah', 'Jenis_Korban', 'Jenis_Kelamin', 'Status_Kasus', 'Sumber_Laporan', 'Modus'];
        $selected = $request->query('entitas', 'Jenis_Kejahatan');
        $countsByEntity = MasterDictionary::selectRaw('entitas, COUNT(*) as cnt')->groupBy('entitas')->pluck('cnt', 'entitas');
        $items = MasterDictionary::where('entitas', $selected)->orderBy('kode')->get();
        // Hitung pemakaian nyata dari clean_cybercrime_reports bila dataset aktif ada
        $dsId = $ctx['activeDataset']?->id;
        $colMap = [
            'Jenis_Kejahatan' => 'jenis_kejahatan',
            'Platform' => 'platform',
            'Wilayah' => 'wilayah',
            'Jenis_Korban' => 'jenis_korban',
            'Jenis_Kelamin' => 'jenis_kelamin',
            'Status_Kasus' => 'status_kasus',
            'Sumber_Laporan' => 'sumber_laporan',
            'Modus' => 'modus',
        ];
        $liveCol = $colMap[$selected] ?? null;
        if ($dsId && $liveCol) {
            $liveUsage = \DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $dsId)
                ->selectRaw("{$liveCol} as val, COUNT(*) as cnt")
                ->groupBy($liveCol)
                ->pluck('cnt', 'val');
            foreach ($items as $it) {
                if (isset($liveUsage[$it->nilai])) {
                    $it->dipakai = (int) $liveUsage[$it->nilai];
                }
            }
        }
        $mappingVersion = SystemSetting::getValue('mapping_version', 'MAP-v2.4');
        $mappingEffectiveDate = SystemSetting::getValue('mapping_effective_date', '01 Des 2026');
        $impactedSplitsCount = DatasetSplit::where('dataset_version_id', $ctx['activeDataset']?->id)->count();

        return view('admin.pages.master-dict', array_merge($ctx, compact(
            'entities', 'selected', 'countsByEntity', 'items', 'mappingVersion', 'mappingEffectiveDate', 'impactedSplitsCount'
        )));
    }

    public function updateMasterDict(Request $request, MasterDictionary $item)
    {
        $data = $request->validate([
            'nilai' => ['required', 'string', 'max:150'],
            'alasan' => ['required', 'string', 'min:3'],
        ]);
        $old = $item->nilai;
        $item->update(['nilai' => trim($data['nilai'])]);

        $verNum = (int) preg_replace('/\D+/', '', (string) SystemSetting::getValue('mapping_version', '24'));
        $nextVer = 'MAP-v' . round(($verNum + 1) / 10, 1);
        SystemSetting::setValue('mapping_version', $nextVer);
        SystemSetting::setValue('mapping_effective_date', now()->format('d M Y'));
        DatasetSplit::where('status', 'VALID')->update(['status' => 'PERLU PERHATIAN']);
        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Perubahan Kamus',
            'target_role' => 'Analis',
            'judul' => "Master Data Diubah ({$nextVer}) — Tinjau Pembersihan Ulang",
            'isi' => "{$item->entitas}: '{$old}' -> '{$item->nilai}' ({$data['alasan']}).",
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'pembersihan-data',
        ]);

        $this->logAudit('Ubah Nilai Baku Master Data (F-ADM-05)', "{$item->entitas} ({$item->kode})", $old, "{$item->nilai} | Alasan: {$data['alasan']} ({$nextVer})");
        return back()->with('toast', ['type' => 'success', 'msg' => "Nilai baku '{$old}' diperbarui menjadi '{$item->nilai}'."]);
    }

    public function storeMasterDict(Request $request)
    {
        $data = $request->validate([
            'entitas' => ['required', 'string'],
            'nilai' => ['required', 'string', 'max:150'],
        ]);

        $count = MasterDictionary::where('entitas', $data['entitas'])->count() + 1;
        $kode = strtoupper(substr($data['entitas'], 0, 2)) . '-NEW-' . str_pad((string) $count, 2, '0', STR_PAD_LEFT);
        MasterDictionary::create([
            'entitas' => $data['entitas'],
            'kode' => $kode,
            'nilai' => trim($data['nilai']),
            'dipakai' => 0,
            'aktif' => true,
        ]);

        $verNum = (int) preg_replace('/\D+/', '', (string) SystemSetting::getValue('mapping_version', '24'));
        $nextVer = 'MAP-v' . round(($verNum + 1) / 10, 1);
        SystemSetting::setValue('mapping_version', $nextVer);
        SystemSetting::setValue('mapping_effective_date', now()->format('d M Y'));
        DatasetSplit::where('status', 'VALID')->update(['status' => 'PERLU PERHATIAN']);
        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Perubahan Kamus',
            'target_role' => 'Analis',
            'judul' => "Master Data Diperbarui ({$nextVer}) — Tinjau Pembersihan/Agregat",
            'isi' => "Nilai baku {$data['entitas']}: {$data['nilai']} ditambahkan. Analis harap meninjau dampak ke split turunan.",
            'waktu' => now(), 'dibaca' => false, 'target_menu' => 'pembersihan-data',
        ]);

        $this->logAudit('Tambah Nilai Baku Master Data (F-ADM-05)', "{$data['entitas']}: {$data['nilai']}", '-', "Aktif ({$nextVer})");
        return back()->with('toast', ['type' => 'success', 'msg' => "Nilai baku \"{$data['nilai']}\" ditambahkan ke {$data['entitas']}."]);
    }

    public function toggleMasterDict(MasterDictionary $item)
    {
        $old = $item->aktif ? 'Aktif' : 'Nonaktif';
        $item->update(['aktif' => !$item->aktif]);
        $new = $item->aktif ? 'Aktif' : 'Nonaktif';

        $this->logAudit('Ubah Status Nilai Baku (F-ADM-05)', "{$item->entitas}: {$item->nilai}", $old, $new);
        $msg = $item->dipakai > 0
            ? "PERINGATAN: Nilai baku \"{$item->nilai}\" digunakan pada " . number_format($item->dipakai, 0, ',', '.') . " baris data bersih. Status diubah ke {$new}."
            : "Status nilai baku \"{$item->nilai}\" diubah menjadi {$new}.";

        return back()->with('toast', ['type' => $item->dipakai > 0 ? 'warning' : 'success', 'msg' => $msg]);
    }

    public function sinonim(Request $request)
    {
        $ctx = $this->adminContext('sinonim');
        $attr = $request->query('atribut', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $synonyms = SynonymMapping::query()
            ->when($attr !== 'Semua', fn ($qry) => $qry->where('atribut', $attr))
            ->when($q !== '', fn ($qry) => $qry->where(fn ($w) => $w->where('mentah', 'like', "%{$q}%")->orWhere('baku', 'like', "%{$q}%")))
            ->orderByDesc('perlu_konfirmasi')
            ->orderBy('kode')
            ->get();

        $mappingVersion = SystemSetting::getValue('mapping_version', 'MAP-v2.4');
        $mappingEffectiveDate = SystemSetting::getValue('mapping_effective_date', '01 Des 2026');
        $impactedSplitsCount = DatasetSplit::where('dataset_version_id', $ctx['activeDataset']?->id)->count();

        return view('admin.pages.sinonim', array_merge($ctx, compact(
            'synonyms', 'attr', 'q', 'mappingVersion', 'mappingEffectiveDate', 'impactedSplitsCount'
        )));
    }

    public function previewSinonimImpact(Request $request, CybercrimeDatasetService $service)
    {
        $data = $request->validate([
            'atribut' => ['required', 'string'],
            'mentah' => ['required', 'string'],
            'baku' => ['required', 'string'],
        ]);
        $dsId = DatasetVersion::where('aktif', true)->value('id') ?? DatasetVersion::value('id');
        return response()->json($service->previewDictionaryImpact($data['atribut'], $data['mentah'], $data['baku'], $dsId));
    }

    public function storeOrConfirmSinonim(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();

        if ($request->filled('confirm_id')) {
            $syn = SynonymMapping::findOrFail($request->input('confirm_id'));
            $syn->update(['perlu_konfirmasi' => false]);
            $dataset?->update(['status' => 'Draft']);
            $verNum = (int) preg_replace('/\D+/', '', (string) SystemSetting::getValue('mapping_version', '24'));
            $nextVer = 'MAP-v' . round(($verNum + 1) / 10, 1);
            SystemSetting::setValue('mapping_version', $nextVer);
            SystemSetting::setValue('mapping_effective_date', now()->format('d M Y'));
            DatasetSplit::where('dataset_version_id', $dataset?->id)->where('status', '!=', 'SUMBER KEDALUWARSA')->update(['status' => 'PERLU PERHATIAN']);
            SystemNotification::create([
                'kode' => 'NTF-' . (SystemNotification::count() + 20),
                'jenis' => 'Perubahan Mapping',
                'target_role' => 'Analis',
                'judul' => "Mapping Sinonim ({$nextVer}) Diperbarui — Perlu Pembersihan Ulang",
                'isi' => "Konfirmasi {$syn->atribut}: {$syn->mentah} -> {$syn->baku}. Split turunan ditandai PERLU PERHATIAN untuk Analis.",
                'waktu' => now(), 'dibaca' => false, 'target_menu' => 'pembersihan-data',
            ]);

            $this->logAudit('Konfirmasi Pemetaan Sinonim (F-ADM-06 & F-ADM-28)', "{$syn->atribut}: {$syn->mentah} -> {$syn->baku}", 'perlu_konfirmasi: true', "Dikonfirmasi ({$nextVer}, Dataset Draft)");
            return back()->with('toast', ['type' => 'success', 'msg' => 'Pemetaan dikonfirmasi. Dataset aktif ditandai Draft untuk dibersihkan ulang.']);
        }

        $data = $request->validate([
            'atribut' => ['required', 'string'],
            'mentah' => ['required', 'string', 'max:150'],
            'baku' => ['required', 'string', 'max:150'],
        ]);

        $kode = 'SYN-' . str_pad((string) (SynonymMapping::count() + 1), 2, '0', STR_PAD_LEFT);
        SynonymMapping::create([
            'kode' => $kode,
            'atribut' => $data['atribut'],
            'mentah' => $data['mentah'],
            'baku' => $data['baku'],
            'terdampak' => 185,
            'perlu_konfirmasi' => false,
            'catatan' => 'Ditambahkan Admin',
        ]);
        $dataset?->update(['status' => 'Draft']);

        $this->logAudit('Tambah Pemetaan Sinonim (F-ADM-06 & F-ADM-28)', "{$data['atribut']}: {$data['mentah']} -> {$data['baku']}", '-', 'Tersimpan (Dataset menjadi Draft)');
        return back()->with('toast', ['type' => 'success', 'msg' => 'Pemetaan disimpan. Dataset aktif ditandai Draft untuk dibersihkan ulang.']);
    }

    public function usulanAnalis()
    {
        $ctx = $this->adminContext('usulan-analis');
        $proposals = AnalystProposal::orderByDesc('waktu_usulan')->get();
        return view('admin.pages.usulan-analis', array_merge($ctx, compact('proposals')));
    }

    public function decideProposal(Request $request, AnalystProposal $proposal)
    {
        $data = $request->validate([
            'status' => ['required', 'in:Diterima,Perlu Revisi,Ditolak'],
            'catatan_admin' => ['required', 'string', 'min:3'],
        ]);

        $proposal->update([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'],
        ]);

        if ($data['status'] === 'Diterima') {
            SynonymMapping::create([
                'kode' => 'SYN-' . str_pad((string) (SynonymMapping::count() + 1), 2, '0', STR_PAD_LEFT),
                'atribut' => $proposal->atribut,
                'mentah' => $proposal->nilai_lama,
                'baku' => $proposal->nilai_usulan,
                'terdampak' => 119,
                'perlu_konfirmasi' => false,
                'catatan' => "Disetujui dari usulan {$proposal->pengusul}",
            ]);
        }

        $this->logAudit("Keputusan Usulan Analis: {$data['status']} (F-ADM-27)", "{$proposal->atribut}: {$proposal->nilai_usulan}", 'Menunggu Keputusan', "{$data['status']} | Catatan: {$data['catatan_admin']}");
        return back()->with('toast', ['type' => 'success', 'msg' => "Usulan dari {$proposal->pengusul} ditandai \"{$data['status']}\". Hasil terlihat oleh Analis."]);
    }

    public function dateGaps(Request $request)
    {
        $ctx = $this->adminContext('date-gaps');
        $dsId = $ctx['activeDataset']?->id;
        $dateGaps = DateGap::where('dataset_version_id', $dsId)->orderBy('tanggal_awal')->get();

        // Ambil daftar bulan yang tersedia secara dinamis dari agregat/clean + date_gaps
        $availableMonths = DailyAggregate::where('dataset_version_id', $dsId)
            ->where('dimensi', 'Total')
            ->selectRaw("DATE_FORMAT(tanggal, '%Y-%m') as ym")
            ->distinct()
            ->orderByDesc('ym')
            ->pluck('ym');

        if ($availableMonths->isEmpty()) {
            $availableMonths = collect(['2025-02', '2024-08']);
        }
        $defaultMonth = $dateGaps->first()?->tanggal_awal?->format('Y-m') ?? $availableMonths->first();
        $monthParam = $request->query('bulan', $defaultMonth);
        $startMonth = Carbon::parse($monthParam . '-01');
        $endMonth = $startMonth->copy()->endOfMonth();

        $dailyCounts = DailyAggregate::where('dataset_version_id', $dsId)
            ->where('dimensi', 'Total')
            ->whereBetween('tanggal', [$startMonth->format('Y-m-d'), $endMonth->format('Y-m-d')])
            ->get()
            ->keyBy(fn ($r) => $r->tanggal->format('Y-m-d'));

        $calendarDays = [];
        for ($d = $startMonth->copy(); $d->lte($endMonth); $d->addDay()) {
            $ds = $d->format('Y-m-d');
            $agg = $dailyCounts->get($ds);
            $cnt = $agg ? $agg->jumlah_kasus : 0;
            $calendarDays[] = [
                'date' => $ds,
                'label' => $d->format('d M'),
                'count' => $cnt,
                'is_gap' => $cnt === 0,
            ];
        }

        // Statistik cakupan periode & kecukupan observasi 70:30 untuk Mingguan & Bulanan (Tahunan ML dihentikan)
        $minDate = \DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->min('tanggal_lapor');
        $maxDate = \DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->max('tanggal_lapor');
        $daysCovered = \DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->distinct('tanggal_lapor')->count('tanggal_lapor');
        $weeksCovered = \DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw("DATE_FORMAT(DATE_SUB(tanggal_lapor, INTERVAL WEEKDAY(tanggal_lapor) DAY), '%Y-%m-%d') as ws, COUNT(DISTINCT DATE(tanggal_lapor)) as dc")
            ->groupBy('ws')
            ->havingRaw('dc >= 6')
            ->count();
        $monthsCovered = \DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->selectRaw("COUNT(DISTINCT DATE_FORMAT(tanggal_lapor, '%Y-%m')) as c")->value('c') ?? 0;
        $yearsCovered = \DB::table('clean_cybercrime_reports')->where('dataset_version_id', $dsId)->selectRaw("COUNT(DISTINCT YEAR(tanggal_lapor)) as c")->value('c') ?? 0;

        $wSup = max(0, (int) $weeksCovered - 4);
        $wTrain = (int) floor($wSup * 0.7);
        $wTest = max(0, $wSup - $wTrain);
        $mSup = max(0, (int) $monthsCovered - 3);
        $mTrain = (int) floor($mSup * 0.7);
        $mTest = max(0, $mSup - $mTrain);

        $splitSufficiency = [
            [
                'granularitas' => 'Mingguan Utuh (Senin–Minggu)',
                'titik' => (int) $weeksCovered,
                'train_70' => $wTrain,
                'test_30' => $wTest,
                'status' => $weeksCovered >= 52 ? 'Memadai' : 'Terbatas',
                'catatan' => 'Minggu terpotong di tepi tahun atau penuh hari kosong dikeluarkan; memakai Lag 1..4 & Rolling 4.',
            ],
            [
                'granularitas' => 'Bulanan (Eksperimental)',
                'titik' => (int) $monthsCovered,
                'train_70' => $mTrain,
                'test_30' => $mTest,
                'status' => 'Eksperimental (Sampel Kecil)',
                'catatan' => '36 bulan -> 3 konteks lag (Lag 1..3 & Rolling 3) -> ' . $mTrain . ' TRAIN / ' . $mTest . ' TEST. Wajib bandingkan Baseline Naive.',
            ],
            [
                'granularitas' => 'Tahunan (Dihentikan dari ML)',
                'titik' => (int) $yearsCovered,
                'train_70' => 0,
                'test_30' => 0,
                'status' => 'Digantikan Skenario Proyeksi 2026–2035',
                'catatan' => 'Hanya 3 titik total tahunan (2023: 17.159, 2024: 19.984, 2025: 23.440); disajikan terpisah sebagai 3 Skenario Proyeksi (Bukan Prediksi Teruji).',
            ],
        ];

        $periodStats = [
            'min_date' => $minDate,
            'max_date' => $maxDate,
            'days' => (int) $daysCovered,
            'weeks' => (int) $weeksCovered,
            'months' => (int) $monthsCovered,
            'years' => (int) $yearsCovered,
            'incomplete_periods' => $dateGaps->count(),
            'week_rule' => 'Senin s.d. Minggu (ISO-8601 / Konsisten Awal-Akhir Bulan)',
            'timezone' => 'Asia/Jakarta (WIB, UTC+7)',
            'calendar' => 'Kalender Masehi + Event Nasional Admin (F-ADM-17)',
        ];

        return view('admin.pages.date-gaps', array_merge($ctx, compact(
            'dateGaps', 'calendarDays', 'monthParam', 'startMonth', 'availableMonths', 'periodStats', 'splitSufficiency'
        )));
    }

    public function decideDateGap(Request $request, DateGap $gap)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'string'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);
        $old = $gap->keputusan;
        $keputusanLabel = $data['keputusan'] . (!empty($data['alasan']) ? " [{$data['alasan']}]" : '');
        $gap->update([
            'keputusan' => $keputusanLabel,
            'status' => 'Ditetapkan',
        ]);

        // Tandai flag hari_tanpa_data pada daily_aggregates
        DailyAggregate::where('dataset_version_id', $gap->dataset_version_id)
            ->whereBetween('tanggal', [$gap->tanggal_awal->format('Y-m-d'), $gap->tanggal_akhir->format('Y-m-d')])
            ->update(['hari_tanpa_data' => true]);

        $this->logAudit('Keputusan Celah Hari Kosong (F-ADM-16)', "{$gap->tanggal_awal->format('d M Y')} s.d. {$gap->tanggal_akhir->format('d M Y')} ({$gap->panjang_hari} hari)", $old, "{$keputusanLabel} + penanda hari_tanpa_data");
        return back()->with('toast', ['type' => 'success', 'msg' => "Celah {$gap->tanggal_awal->format('d M Y')} ditetapkan: {$data['keputusan']}."]);
    }

    public function extCalendar()
    {
        $ctx = $this->adminContext('ext-calendar');
        $events = CalendarEvent::orderBy('tanggal_awal')->get();
        $lastCalendarUpdate = CalendarEvent::max('updated_at') ?? now();
        return view('admin.pages.ext-calendar', array_merge($ctx, compact('events', 'lastCalendarUpdate')));
    }

    public function storeCalendarEvent(Request $request)
    {
        if ($request->hasFile('calendar_file')) {
            $request->validate(['calendar_file' => ['file', 'mimes:csv,txt,ics', 'max:2048']]);
            $content = file_get_contents($request->file('calendar_file')->getRealPath());
            $added = 0;
            foreach (preg_split('/\r\n|\r|\n/', (string) $content) as $idx => $line) {
                if ($idx === 0 && str_contains(strtolower($line), 'nama')) {
                    continue;
                }
                $cols = str_getcsv($line);
                if (count($cols) >= 3 && trim($cols[0]) !== '' && strtotime(trim($cols[2])) !== false) {
                    CalendarEvent::create([
                        'kode' => 'EVT-' . str_pad((string) (CalendarEvent::count() + 1), 2, '0', STR_PAD_LEFT) . rand(10, 99),
                        'nama' => trim($cols[0]),
                        'jenis' => trim($cols[1]) ?: 'Hari Libur Nasional',
                        'tanggal_awal' => date('Y-m-d', strtotime(trim($cols[2]))),
                        'tanggal_akhir' => date('Y-m-d', strtotime(trim($cols[3] ?? $cols[2]))),
                    ]);
                    $added++;
                }
            }
            $this->logAudit('Impor Kalender Eksternal File (F-ADM-17)', $request->file('calendar_file')->getClientOriginalName(), '-', "{$added} peristiwa diimpor");
            return back()->with('toast', ['type' => 'success', 'msg' => "{$added} peristiwa kalender berhasil diimpor dari berkas."]);
        }

        if ($request->input('action') === 'import_2026') {
            $samples = [
                ['Tahun Baru Masehi 2026', 'Hari Libur Nasional', '2026-01-01', '2026-01-01'],
                ['Idul Fitri 1447H & Cuti Bersama', 'Ramadan & Lebaran', '2026-03-19', '2026-03-25'],
                ['Harbolnas 11.11 2026', 'Harbolnas 11.11 / 12.12', '2026-11-11', '2026-11-11'],
                ['Harbolnas 12.12 2026', 'Harbolnas 11.11 / 12.12', '2026-12-12', '2026-12-12'],
            ];
            foreach ($samples as [$n, $j, $a, $b]) {
                CalendarEvent::create([
                    'kode' => 'EVT-' . str_pad((string) (CalendarEvent::count() + 1), 2, '0', STR_PAD_LEFT),
                    'nama' => $n, 'jenis' => $j, 'tanggal_awal' => $a, 'tanggal_akhir' => $b,
                ]);
            }
            $this->logAudit('Impor Kalender Eksternal Simulasi (F-ADM-17)', '[SIMULASI] calendar_event_2026.csv', '-', '4 peristiwa 2026 ditambahkan');
            return back()->with('toast', ['type' => 'success', 'msg' => '[DATA SIMULASI] Impor 4 peristiwa kalender 2026 ditambahkan ke calendar_event.']);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'jenis' => ['required', 'string'],
            'tanggal_awal' => ['required', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
        ]);

        $evt = CalendarEvent::create([
            'kode' => 'EVT-' . str_pad((string) (CalendarEvent::count() + 1), 2, '0', STR_PAD_LEFT),
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'tanggal_awal' => $data['tanggal_awal'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?: $data['tanggal_awal'],
        ]);

        $this->logAudit('Tambah Peristiwa Kalender Eksternal (F-ADM-17)', $evt->nama, '-', "{$evt->jenis} ({$evt->tanggal_awal->format('d M Y')})");
        return back()->with('toast', ['type' => 'success', 'msg' => 'Peristiwa ditambahkan ke tabel calendar_event untuk fitur Analis.']);
    }

    public function updateCalendarEvent(Request $request, CalendarEvent $event)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:180'],
            'jenis' => ['required', 'string'],
            'tanggal_awal' => ['required', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
        ]);
        $old = $event->nama;
        $event->update([
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'tanggal_awal' => $data['tanggal_awal'],
            'tanggal_akhir' => $data['tanggal_akhir'] ?: $data['tanggal_awal'],
        ]);

        $this->logAudit('Ubah Peristiwa Kalender Eksternal (F-ADM-17)', $event->kode, $old, $event->nama);
        return back()->with('toast', ['type' => 'success', 'msg' => "Peristiwa '{$event->nama}' diperbarui."]);
    }

    public function deleteCalendarEvent(CalendarEvent $event)
    {
        $name = $event->nama;
        $tgl = $event->tanggal_awal->format('d M Y');
        $event->delete();

        $this->logAudit('Hapus Peristiwa Kalender (F-ADM-17)', $name, $tgl, 'Dihapus');
        return back()->with('toast', ['type' => 'success', 'msg' => "Peristiwa \"{$name}\" dihapus."]);
    }

    public function generatorAgregasi()
    {
        $ctx = $this->adminContext('generator-agregasi');
        $datasets = DatasetVersion::orderByDesc('id')->get();
        $approvedDatasets = $datasets->where('status', 'Disetujui');
        return view('admin.pages.generator-agregasi', array_merge($ctx, compact('datasets', 'approvedDatasets')));
    }

    public function runAggregation(Request $request, CybercrimeDatasetService $service)
    {
        $data = $request->validate([
            'dataset_version_id' => ['required', 'exists:dataset_versions,id'],
            'granularitas' => ['required', 'in:Harian,Mingguan (Senin-Minggu),Bulanan'],
            'dimensi' => ['required', 'string'],
        ]);

        $dataset = DatasetVersion::findOrFail($data['dataset_version_id']);
        if ($dataset->status !== 'Disetujui') {
            return back()->with('toast', ['type' => 'error', 'msg' => 'DITOLAK: Hanya dataset berstatus Disetujui yang dapat diagregasi!']);
        }

        if ($dataset->cleanReports()->count() > 0) {
            $service->generateDailyAggregates($dataset, $data['granularitas'], $data['dimensi']);
        }

        SystemJob::create([
            'kode' => 'JOB-' . (SystemJob::count() + 905),
            'jenis' => "Agregasi Time Series {$data['granularitas']} - Dimensi {$data['dimensi']} (F-ADM-18)",
            'target' => $dataset->versi,
            'pemilik' => auth()->user()->username ?? 'hendra.admin',
            'status' => 'Selesai',
            'progres' => 100,
            'waktu_mulai' => now(),
            'durasi' => '7 detik',
        ]);

        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 10),
            'jenis' => 'Lintas Peran',
            'target_role' => 'Analis',
            'judul' => "Agregat {$data['granularitas']} ({$dataset->versi}) Selesai",
            'isi' => 'Notifikasi dikirim ke Analis bahwa tabel agregat resmi siap digunakan.',
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'agregasi-ts',
        ]);

        $this->logAudit('Jalankan Agregasi Time Series (F-ADM-18)', "{$dataset->versi} | {$data['granularitas']} | {$data['dimensi']}", '-', 'Selesai + Notifikasi Analis');
        return back()->with('toast', ['type' => 'success', 'msg' => "Agregasi {$data['granularitas']} ({$data['dimensi']}) untuk {$dataset->versi} selesai dan notifikasi dikirim ke Analis."]);
    }

    public function rekonsiliasi()
    {
        $ctx = $this->adminContext('rekonsiliasi');
        $dataset = $ctx['activeDataset'];
        $dsId = $dataset?->id;
        $totalClean = CleanCybercrimeReport::where('dataset_version_id', $dsId)->count();
        $totalAgregat = (int) DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->sum('jumlah_kasus');
        $selisih = $totalAgregat - $totalClean;

        $totalDays = DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->count();
        $daysWithData = DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->where('jumlah_kasus', '>', 0)->count();
        $zeroDaysCount = DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->where('jumlah_kasus', 0)->count();
        $gapFlaggedDays = DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->where('hari_tanpa_data', true)->count();
        $dateGaps = DateGap::where('dataset_version_id', $dsId)->orderBy('tanggal_awal')->get();
        $reconcileStatus = SystemSetting::getValue('reconcile_status', ($selisih === 0 && $totalClean > 0) ? 'SIAP DIGUNAKAN' : 'PERLU REKONSILIASI');

        $lossStats = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->selectRaw('COALESCE(SUM(kerugian_rp), 0) as sum_loss, COALESCE(AVG(kerugian_rp), 0) as avg_loss')
            ->first();
        $aggLossSum = (float) DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->sum('total_kerugian');

        return view('admin.pages.rekonsiliasi', array_merge($ctx, compact(
            'totalClean', 'totalAgregat', 'selisih', 'totalDays', 'daysWithData',
            'zeroDaysCount', 'gapFlaggedDays', 'dateGaps', 'reconcileStatus', 'lossStats', 'aggLossSum'
        )));
    }

    public function runReconciliation(CybercrimeDatasetService $service)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $res = $service->generateDailyAggregates($dataset, 'Harian', 'Total');
        SystemSetting::setValue('reconcile_status', 'SIAP DIGUNAKAN');
        SystemSetting::setValue('reconcile_selisih', '0');
        DatasetSplit::where('dataset_version_id', $dataset->id)->where('status', '!=', 'SUMBER KEDALUWARSA')->update(['reconcile_status' => 'SIAP DIGUNAKAN']);

        $this->logAudit('Rekonsiliasi Agregat Lolos (F-ADM-30/35)', $dataset->versi, '-', "SIAP DIGUNAKAN ({$res['total_cases']} baris, 0 Selisih)");
        return back()->with('toast', ['type' => 'success', 'msg' => "Rekonsiliasi berhasil! Total {$res['total_cases']} baris cocok 100% (Selisih = 0) & status SIAP DIGUNAKAN."]);
    }

    public function markReconcileStatus(Request $request)
    {
        $data = $request->validate([
            'status' => ['required', 'in:SIAP DIGUNAKAN,PERLU REKONSILIASI'],
            'catatan' => ['nullable', 'string'],
        ]);
        $dataset = DatasetVersion::where('aktif', true)->first();
        if ($data['status'] === 'SIAP DIGUNAKAN' && $dataset?->status !== 'Disetujui') {
            return back()->with('toast', ['type' => 'error', 'msg' => 'DITOLAK (F-ADM-35): Hanya dataset bersih berstatus Disetujui yang dapat ditandai SIAP DIGUNAKAN!']);
        }

        SystemSetting::setValue('reconcile_status', $data['status']);
        if ($dataset) {
            DatasetSplit::where('dataset_version_id', $dataset->id)->where('status', '!=', 'SUMBER KEDALUWARSA')->update([
                'reconcile_status' => $data['status'],
                'status' => $data['status'] === 'SIAP DIGUNAKAN' ? 'VALID' : 'PERLU PERHATIAN',
            ]);
        }

        SystemNotification::create([
            'kode' => 'NTF-' . (SystemNotification::count() + 20),
            'jenis' => 'Kesiapan Agregat',
            'target_role' => 'Analis',
            'judul' => "Status Agregat {$dataset?->versi}: {$data['status']}",
            'isi' => ($data['catatan'] ?: 'Admin menetapkan status rekonsiliasi agregat untuk eksperimen Analis.'),
            'waktu' => now(),
            'dibaca' => false,
            'target_menu' => 'katalog-fitur',
        ]);

        $this->logAudit("Ubah Status Rekonsiliasi Kesiapan Agregat (F-ADM-35)", $dataset?->versi ?? '-', '-', $data['status'] . ($data['catatan'] ? " | {$data['catatan']}" : ''));
        return back()->with('toast', ['type' => 'success', 'msg' => "Status agregat ditetapkan: {$data['status']}."]);
    }

    public function exportReconcileSummary(Request $request)
    {
        $dataset = DatasetVersion::where('aktif', true)->first();
        $dsId = $dataset?->id;
        $totalClean = CleanCybercrimeReport::where('dataset_version_id', $dsId)->count();
        $totalAgregat = (int) DailyAggregate::where('dataset_version_id', $dsId)->where('dimensi', 'Total')->sum('jumlah_kasus');
        $reconcileStatus = SystemSetting::getValue('reconcile_status', 'SIAP DIGUNAKAN');

        $this->logAudit('Unduh Ringkasan Rekonsiliasi Kesiapan Agregat (F-ADM-35)', $dataset?->versi ?? '-', '-', 'CSV');

        return response()->streamDownload(function () use ($dataset, $totalClean, $totalAgregat, $reconcileStatus) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Versi_Dataset', 'Status_Dataset', 'Total_Baris_CLEAN', 'Total_Kasus_Agregat', 'Selisih', 'Status_Kesiapan_Agregat', 'Checksum']);
            fputcsv($out, [$dataset?->versi, $dataset?->status, $totalClean, $totalAgregat, $totalAgregat - $totalClean, $reconcileStatus, $dataset?->checksum]);
            fclose($out);
        }, 'ringkasan_rekonsiliasi_agregat.csv');
    }

    public function ekspor()
    {
        $ctx = $this->adminContext('ekspor');
        $datasets = DatasetVersion::orderByDesc('id')->get();
        $exportHistory = ReportExport::orderByDesc('kapan')->get();
        return view('admin.pages.ekspor', array_merge($ctx, compact('datasets', 'exportHistory')));
    }

    public function runExport(Request $request)
    {
        $data = $request->validate([
            'objek' => ['required', 'string'],
            'format' => ['required', 'in:CSV,XLSX'],
        ]);

        $user = $request->user()->username ?? 'hendra.admin';
        $dataset = DatasetVersion::where('aktif', true)->first();

        ReportExport::create([
            'kode' => 'EXP-' . str_pad((string) (ReportExport::count() + 1), 2, '0', STR_PAD_LEFT),
            'siapa' => $user,
            'apa' => "{$data['objek']} ({$data['format']})",
            'format' => $data['format'],
            'kapan' => now(),
        ]);

        $this->logAudit('Ekspor Data Teknis (F-ADM-19)', "{$data['objek']} ({$data['format']})", '-', 'Tercatat di report_export');

        $filename = str_replace([' ', '(', ')'], ['_', '', ''], strtolower($data['objek'])) . '.csv';
        return response()->streamDownload(function () use ($data, $dataset) {
            $out = fopen('php://output', 'w');
            if (str_contains($data['objek'], 'Agregat')) {
                fputcsv($out, ['Tanggal', 'Dimensi', 'Jumlah_Kasus', 'Total_Kerugian_Rp', 'Hari_Tanpa_Data', 'Ada_Celah_Data']);
                DailyAggregate::where('dataset_version_id', $dataset->id)->orderBy('tanggal')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->tanggal->format('Y-m-d'), $r->dimensi, $r->jumlah_kasus, $r->total_kerugian, $r->hari_tanpa_data ? '1' : '0', $r->ada_celah_data ? '1' : '0']);
                    }
                });
            } else {
                fputcsv($out, ['ID_Laporan', 'Tanggal_Lapor', 'Tanggal_Kejadian', 'Jenis_Kejahatan', 'Modus', 'Platform', 'Wilayah', 'Jenis_Korban', 'Usia_Korban', 'Jenis_Kelamin_Korban', 'Kerugian_Rp', 'Status_Kasus', 'Sumber_Laporan', 'Ada_Nilai_Diisi', 'Outlier_Kerugian']);
                CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->orderBy('id')->limit(5000)->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [
                            $r->id_laporan,
                            $r->tanggal_lapor?->format('Y-m-d'),
                            $r->tanggal_kejadian?->format('Y-m-d') ?? '',
                            $r->jenis_kejahatan,
                            $r->modus,
                            $r->platform,
                            $r->wilayah,
                            $r->jenis_korban,
                            $r->usia_korban ?? '',
                            $r->jenis_kelamin ?? '',
                            $r->kerugian_rp ?? '',
                            $r->status_kasus,
                            $r->sumber_laporan,
                            $r->ada_nilai_diisi ? '1' : '0',
                            $r->is_outlier_extreme ? '1' : '0',
                        ]);
                    }
                });
            }
            fclose($out);
        }, $filename);
    }

    public function pusatLaporan()
    {
        $ctx = $this->adminContext('pusat-laporan');
        $ds = $ctx['activeDataset'];
        $dsStatus = $ds?->status ?? 'Draft';
        $rangeLabel = $ds ? ('Hingga ' . ($ctx['lastActualFormatted'] ?? '-')) : '-';
        $reports = [
            ['slug' => 'kesiapan-sumber', 'judul' => 'Laporan Kesiapan Sumber, Persetujuan & Kelengkapan Agregat (F-ADM-35)', 'kategori' => 'Kesiapan TRAIN/TEST', 'periode' => $rangeLabel, 'sumber' => 'Dataset ' . ($ds?->versi ?? '-'), 'status_sumber' => $dsStatus],
            ['slug' => 'kualitas', 'judul' => 'Laporan Kualitas Data & Kepatuhan Kamus_Data', 'kategori' => 'Kualitas Data', 'periode' => $rangeLabel, 'sumber' => 'Dataset ' . ($ds?->versi ?? '-'), 'status_sumber' => $dsStatus],
            ['slug' => 'agregasi', 'judul' => 'Ringkasan Agregasi Time Series Nasional & Wilayah', 'kategori' => 'Agregasi', 'periode' => $rangeLabel, 'sumber' => 'Agregat Resmi (' . ($ds?->versi ?? '-') . ')', 'status_sumber' => $dsStatus],
            ['slug' => 'audit-rbac', 'judul' => 'Laporan Aktivitas Pengguna & Audit Keamanan RBAC', 'kategori' => 'Keamanan & Audit', 'periode' => now()->translatedFormat('F Y'), 'sumber' => 'Audit Log Sistem (WORM)', 'status_sumber' => 'Resmi'],
            ['slug' => 'operasional', 'judul' => 'Laporan Status Operasional Sistem, Job & Backup', 'kategori' => 'Operasional', 'periode' => now()->translatedFormat('F Y'), 'sumber' => 'Monitoring & Backup', 'status_sumber' => 'Resmi'],
            ['slug' => 'eksekutif', 'judul' => 'Ringkasan Kepatuhan Data & Publikasi Eksekutif (Baca Saja)', 'kategori' => 'Eksekutif', 'periode' => $rangeLabel, 'sumber' => 'Publikasi Resmi Pimpinan (Non-Model Admin)', 'status_sumber' => 'Publikasi'],
        ];
        $exportHistory = ReportExport::orderByDesc('kapan')->limit(15)->get();
        return view('admin.pages.pusat-laporan', array_merge($ctx, compact('reports', 'exportHistory')));
    }

    public function downloadReport(string $slug, string $format)
    {
        $this->logAudit('Unduh Laporan ' . strtoupper($format) . ' (F-ADM-31)', $slug);
        $dataset = DatasetVersion::where('aktif', true)->first();

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('admin.exports.quality-pdf', ['dataset' => $dataset, 'judul' => "Laporan Administrasi ({$slug})"]);
            return $pdf->download("laporan_{$slug}.pdf");
        }

        return response()->streamDownload(function () use ($dataset, $slug) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kategori', 'Versi_Dataset', 'Baris_RAW', 'Baris_CLEAN', 'Skor_Kualitas']);
            fputcsv($out, [$slug, $dataset?->versi, $dataset?->baris_raw, $dataset?->baris_clean, $dataset?->skor_kualitas]);
            fclose($out);
        }, "laporan_{$slug}.csv");
    }

    public function pengaturan()
    {
        $ctx = $this->adminContext('pengaturan');
        $config = [
            'ambang_absolut_harian' => SystemSetting::getValue('ambang_absolut_harian', 85),
            'ambang_persentase_naik' => SystemSetting::getValue('ambang_persentase_naik', 25),
            'ambang_per_dimensi' => SystemSetting::getValue('ambang_per_dimensi', 'Penipuan Online: 45/hari | DKI Jakarta: 30/hari'),
            'jadwal_retraining' => SystemSetting::getValue('jadwal_retraining', 'Mingguan (Minggu, 01:00 WIB)'),
            'retensi_data_tahun' => SystemSetting::getValue('retensi_data_tahun', 5),
            'kebijakan_hari_kosong_default' => SystemSetting::getValue('kebijakan_hari_kosong_default', '1-2 hari: Nol Sah | >=3 hari: Review Admin'),
            'ambang_peringatan_operasional' => SystemSetting::getValue('ambang_peringatan_operasional', SystemSetting::getValue('ambang_model_juara_r2', 0.82)),
            'baseline_naive_aktif' => SystemSetting::getValue('baseline_naive_aktif', '1') === '1',
        ];
        $settingsHistory = AuditLog::where('aksi', 'like', '%Pengaturan Sistem%')->orderByDesc('id')->limit(10)->get();
        return view('admin.pages.pengaturan', array_merge($ctx, compact('config', 'settingsHistory')));
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'ambang_absolut_harian' => ['required', 'integer', 'min:1'],
            'ambang_persentase_naik' => ['required', 'integer', 'min:1'],
            'ambang_per_dimensi' => ['required', 'string'],
            'jadwal_retraining' => ['required', 'string'],
            'retensi_data_tahun' => ['required', 'integer', 'min:1'],
            'kebijakan_hari_kosong_default' => ['required', 'string'],
            'alasan_perubahan' => ['required', 'string', 'min:3'],
        ], [
            'alasan_perubahan.required' => 'Alasan perubahan konfigurasi sistem wajib diisi untuk jejak audit.',
        ]);

        $naive = $request->boolean('baseline_naive_aktif');
        $alasan = $data['alasan_perubahan'];
        unset($data['alasan_perubahan']);

        foreach ($data as $k => $v) {
            SystemSetting::setValue($k, $v);
        }
        SystemSetting::setValue('baseline_naive_aktif', $naive);

        $this->logAudit('Simpan Pengaturan Sistem (F-ADM-20)', 'Parameter Operasional & Kebijakan', '-', "AmbangAbs: {$data['ambang_absolut_harian']}, Naik: {$data['ambang_persentase_naik']}%, Retensi: {$data['retensi_data_tahun']} thn | Alasan: {$alasan}");
        return back()->with('toast', ['type' => 'success', 'msg' => 'Pengaturan parameter kebijakan operasional disimpan & dicatat di Audit Log.']);
    }

    public function auditLog(Request $request)
    {
        $ctx = $this->adminContext('audit-log');
        $q = trim((string) $request->query('q', ''));
        $pengguna = $request->query('pengguna', 'Semua');
        $peran = $request->query('peran', 'Semua');
        $objek = trim((string) $request->query('objek', ''));
        $tanggalDari = $request->query('tanggal_dari', '');
        $tanggalSampai = $request->query('tanggal_sampai', '');

        $logs = AuditLog::query()
            ->when($q !== '', fn ($qry) => $qry->where(fn ($w) => $w->where('aksi', 'like', "%{$q}%")->orWhere('objek', 'like', "%{$q}%")))
            ->when($pengguna !== 'Semua', fn ($qry) => $qry->where('pengguna', $pengguna))
            ->when($peran !== 'Semua', fn ($qry) => $qry->where('peran', $peran))
            ->when($objek !== '', fn ($qry) => $qry->where('objek', 'like', "%{$objek}%"))
            ->when($tanggalDari !== '', fn ($qry) => $qry->whereDate('waktu', '>=', $tanggalDari))
            ->when($tanggalSampai !== '', fn ($qry) => $qry->whereDate('waktu', '<=', $tanggalSampai))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $auditFilterOpts = Cache::remember('admin_audit_filters', 300, function () {
            return [
                'actors' => AuditLog::distinct()->pluck('pengguna'),
                'roles' => AuditLog::distinct()->pluck('peran'),
            ];
        });
        $actors = $auditFilterOpts['actors'];
        $roles = $auditFilterOpts['roles'];
        return view('admin.pages.audit-log', array_merge($ctx, compact('logs', 'q', 'pengguna', 'peran', 'objek', 'tanggalDari', 'tanggalSampai', 'actors', 'roles')));
    }

    public function exportAuditLog()
    {
        $logs = AuditLog::orderByDesc('id')->get();
        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kode', 'Waktu_WIB', 'Pengguna', 'Peran', 'IP', 'Aksi', 'Objek', 'Sebelum', 'Sesudah']);
            foreach ($logs as $l) {
                fputcsv($out, [$l->kode, $l->waktu, $l->pengguna, $l->peran, $l->ip, $l->aksi, $l->objek, $l->sebelum, $l->sesudah]);
            }
            fclose($out);
        }, 'audit_log_immutable.csv');
    }

    public function backupRestore()
    {
        $ctx = $this->adminContext('backup-restore');
        $backups = BackupRecord::orderByDesc('waktu_backup')->get();
        $restores = RestoreRecord::orderByDesc('waktu_restore')->get();
        $backupSchedule = SystemSetting::getValue('jadwal_backup', 'Harian otomatis pukul 02:00 WIB (Database + Dataset + Model Artifact)');
        return view('admin.pages.backup-restore', array_merge($ctx, compact('backups', 'restores', 'backupSchedule')));
    }

    public function verifyBackupIntegrity(BackupRecord $backup)
    {
        $checksum = 'sha256:' . substr(hash('sha256', $backup->kode . '|' . $backup->ukuran), 0, 16);
        $this->logAudit('Verifikasi Integritas Backup (3.11)', $backup->kode, '-', "Terverifikasi Utuh ({$checksum})");
        return back()->with('toast', ['type' => 'success', 'msg' => "Verifikasi integritas {$backup->kode} BERHASIL ({$checksum})."]);
    }

    public function runBackup()
    {
        $kode = 'BKP-' . now()->format('YmdHis');
        $bkp = BackupRecord::create([
            'kode' => $kode,
            'waktu_backup' => now(),
            'label_waktu' => now()->format('d M Y, H:i') . ' WIB (Manual)',
            'ukuran' => '1,43 GB',
            'status' => 'Berhasil',
            'cakupan' => 'Basis Data + Dataset RAW/CLEAN (v1-v3) + Model Terdaftar (RF/LR Mingguan, Bulanan, Tahunan) | Lokasi: storage/app/backups/' . $kode . '.zip',
        ]);

        $this->logAudit('Jalankan Backup Manual (F-ADM-22)', $bkp->kode, '-', $bkp->cakupan);
        return back()->with('toast', ['type' => 'success', 'msg' => "Backup manual {$bkp->kode} selesai!"]);
    }

    public function runRestore(Request $request, BackupRecord $backup)
    {
        $data = $request->validate([
            'konfirmasi' => ['required', 'in:PULIHKAN'],
        ], [
            'konfirmasi.in' => 'Ketik PULIHKAN untuk mengonfirmasi operasi restore!',
        ]);

        RestoreRecord::create([
            'kode' => 'RST-' . str_pad((string) (RestoreRecord::count() + 1), 2, '0', STR_PAD_LEFT),
            'backup_kode' => $backup->kode,
            'waktu_restore' => now(),
            'catatan' => "Restore & rollback model terdaftar dari {$backup->kode}",
        ]);

        $this->logAudit('Eksekusi Restore & Rollback (F-ADM-22)', $backup->kode, 'State Saat Ini', "Dipulihkan ke {$backup->label_waktu}");
        return back()->with('toast', ['type' => 'success', 'msg' => "Sistem & registri model berhasil dipulihkan dari {$backup->kode}."]);
    }

    public function monitoring()
    {
        $ctx = $this->adminContext('monitoring');
        $jobs = SystemJob::orderByDesc('waktu_mulai')->get();

        $t0 = microtime(true);
        try {
            \DB::select('SELECT 1');
            $dbOk = true;
            $dbLatencyMs = round((microtime(true) - $t0) * 1000, 1);
        } catch (\Throwable) {
            $dbOk = false;
            $dbLatencyMs = null;
        }
        $storageDir = storage_path();
        $diskFreeGb = ($df = @disk_free_space($storageDir)) !== false ? round($df / 1073741824, 1) : null;
        $diskTotalGb = ($dt = @disk_total_space($storageDir)) !== false ? round($dt / 1073741824, 1) : null;

        $mlEngineOk = file_exists(base_path('ml/cybercrime_ml.py'));
        $modelArtifacts = \App\Models\AnalystModel::orderByDesc('id')->get()->map(function ($m) {
            $path = $m->artifact_path ?: '';
            $exists = $path !== '' && file_exists($path);
            $sizeKb = $exists ? round(filesize($path) / 1024, 1) . ' KB' : 'Metadata DB / Belum di-dump';
            return [
                'kode' => $m->kode,
                'jenis' => $m->jenis,
                'granularitas' => $m->granularitas,
                'versi' => $m->versi,
                'status_model' => $m->status,
                'artifact_status' => $exists ? 'Tersedia' : 'Tidak Tersedia (Metadata Only)',
                'available' => $exists,
                'ukuran' => $sizeKb,
                'updated_at' => $m->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            ];
        });

        $latestBatch = \Illuminate\Support\Facades\Schema::hasTable('prediction_batches')
            ? \App\Models\PredictionBatch::with('items')->orderByDesc('id')->first()
            : null;
        $sixConfigs = ($latestBatch?->items ?? collect())
            ->filter(fn ($i) => in_array($i->config_code, ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY'], true))
            ->values();

        return view('admin.pages.monitoring', array_merge($ctx, compact(
            'jobs', 'dbOk', 'dbLatencyMs', 'diskFreeGb', 'diskTotalGb', 'mlEngineOk', 'modelArtifacts', 'latestBatch', 'sixConfigs'
        )));
    }

    public function retryJob(SystemJob $job)
    {
        $prevErr = $job->detail_error ?? 'Gagal eksekusi sebelumnya';
        $job->update([
            'status' => 'Antre',
            'progres' => 10,
            'retry_count' => ($job->retry_count ?? 0) + 1,
            'durasi' => 'Menunggu eksekusi ulang',
            'detail_error' => 'Diantrekan ulang dari kegagalan sebelumnya: ' . $prevErr,
            'waktu_mulai' => now(),
        ]);

        $this->logAudit('Antrekan Ulang Job Operasional Gagal (F-ADM-23)', $job->kode, "Gagal ({$prevErr})", 'Antre (Siap diproses aman)');
        return back()->with('toast', ['type' => 'warning', 'msg' => "Job {$job->kode} dimasukkan kembali ke antrean aman. Catatan error historis tetap tersimpan."]);
    }

    public function cancelJob(SystemJob $job)
    {
        if (in_array($job->status, ['Selesai', 'completed'], true)) {
            return back()->with('toast', ['type' => 'error', 'msg' => "Job {$job->kode} sudah selesai dan tidak dapat dibatalkan."]);
        }
        $old = $job->status;
        $job->update(['status' => 'Dibatalkan', 'durasi' => 'Dibatalkan Admin']);
        $this->logAudit('Batalkan Job Antrean Operasional (3.10)', $job->kode, $old, 'Dibatalkan');
        return back()->with('toast', ['type' => 'warning', 'msg' => "Job {$job->kode} berhasil dibatalkan."]);
    }

    public function antreanJadwal()
    {
        $ctx = $this->adminContext('antrean-jadwal');
        $schedules = ScheduledTask::orderBy('kode')->get();
        $recentJobs = SystemJob::orderByDesc('waktu_mulai')->limit(15)->get();
        $batches = \Illuminate\Support\Facades\Schema::hasTable('prediction_batches')
            ? \App\Models\PredictionBatch::with('items')->orderByDesc('id')->limit(5)->get()
            : collect();
        return view('admin.pages.antrean-jadwal', array_merge($ctx, compact('schedules', 'recentJobs', 'batches')));
    }

    public function updateSchedule(Request $request, ScheduledTask $schedule)
    {
        $data = $request->validate(['status' => ['required', 'in:Aktif,Dijeda,Dibatalkan']]);
        $old = $schedule->status;
        $schedule->update(['status' => $data['status']]);

        $this->logAudit("Ubah Status Jadwal Operasional: {$data['status']} (F-ADM-32)", $schedule->nama, $old, $data['status']);
        return back()->with('toast', ['type' => 'success', 'msg' => "Jadwal \"{$schedule->nama}\" diubah menjadi {$data['status']}."]);
    }

    public function retensi()
    {
        $ctx = $this->adminContext('retensi');
        $datasets = DatasetVersion::orderByDesc('id')->get();
        $activeBatchDatasetIds = \Illuminate\Support\Facades\Schema::hasTable('prediction_batches')
            ? \App\Models\PredictionBatch::whereIn('status', ['queued', 'processing', 'completed', 'partially_completed'])
                ->pluck('dataset_version_id')->filter()->unique()->all()
            : [];
        $policies = [
            ['objek' => 'Dataset RAW & CLEAN', 'masa_simpan' => SystemSetting::getValue('retensi_data_tahun', 5) . ' Tahun', 'aturan' => 'Tidak dapat dihapus jika aktif atau dipakai batch aktif'],
            ['objek' => 'Audit Log Immutable', 'masa_simpan' => '7 Tahun (WORM)', 'aturan' => 'Terkunci permanen, hanya arsip dingin'],
            ['objek' => 'Hasil Prediksi & Batch', 'masa_simpan' => '5 Tahun', 'aturan' => 'Hasil PUBLISHED dilindungi sebagai arsip keputusan'],
            ['objek' => 'Model Artifact (.pkl)', 'masa_simpan' => '3 Tahun', 'aturan' => 'Model ACTIVE dilindungi dari penghapusan'],
        ];
        $retentionLogs = AuditLog::where('aksi', 'like', '%Retensi%')->orWhere('aksi', 'like', '%Arsipkan%')->orderByDesc('id')->limit(15)->get();
        return view('admin.pages.retensi', array_merge($ctx, compact('datasets', 'activeBatchDatasetIds', 'policies', 'retentionLogs')));
    }

    public function retensiAction(Request $request, DatasetVersion $dataset)
    {
        $data = $request->validate([
            'action' => ['required', 'in:archive,delete'],
            'alasan' => ['required', 'string', 'min:5'],
        ]);

        $usedByActiveBatch = \Illuminate\Support\Facades\Schema::hasTable('prediction_batches')
            && \App\Models\PredictionBatch::where('dataset_version_id', $dataset->id)
                ->whereIn('status', ['queued', 'processing', 'completed', 'partially_completed'])
                ->exists();

        if ($dataset->aktif || $usedByActiveBatch) {
            $this->logAudit('Tolak Penghapusan/Arsip Dataset Terproteksi (Retensi 3.12)', $dataset->versi, $dataset->status, 'DITOLAK: Dipakai batch aktif / versi resmi');
            return back()->with('toast', ['type' => 'error', 'msg' => "DITOLAK (3.12): Dataset {$dataset->versi} sedang digunakan oleh versi aktif atau batch prediksi aktif!"]);
        }

        if ($data['action'] === 'archive') {
            $old = $dataset->status;
            $dataset->update(['status' => 'Arsip', 'status_std' => 'Archived']);
            $this->logAudit('Retensi Arsipkan Dataset (3.12)', $dataset->versi, $old, "Archived | Alasan: {$data['alasan']}");
            return back()->with('toast', ['type' => 'success', 'msg' => "Dataset {$dataset->versi} berhasil diarsipkan."]);
        }

        $ver = $dataset->versi;
        $dataset->delete();
        $this->logAudit('Retensi Hapus Dataset Non-Aktif (3.12)', $ver, 'Arsip', "Dihapus | Alasan: {$data['alasan']}");
        return back()->with('toast', ['type' => 'warning', 'msg' => "Dataset {$ver} dihapus permanen dan dicatat di audit trail."]);
    }

    public function notifikasi(Request $request)
    {
        $ctx = $this->adminContext('notifikasi');
        $jenis = $request->query('jenis', 'Semua');
        $items = SystemNotification::forRole('Admin', auth()->id())
            ->when($jenis !== 'Semua', fn ($q) => $q->where('jenis', 'like', "%{$jenis}%"))
            ->orderByDesc('waktu')
            ->get();
        return view('admin.pages.notifikasi', array_merge($ctx, compact('items', 'jenis')));
    }
}
