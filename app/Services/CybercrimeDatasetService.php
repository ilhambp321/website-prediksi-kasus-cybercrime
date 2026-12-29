<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CellChangeLog;
use App\Models\CleanCybercrimeReport;
use App\Models\DailyAggregate;
use App\Models\DatasetVersion;
use App\Models\DateGap;
use App\Models\IdConflict;
use App\Models\MasterDictionary;
use App\Models\QuarantineItem;
use App\Models\RawCybercrimeReport;
use App\Models\SynonymMapping;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use XMLReader;
use ZipArchive;

class CybercrimeDatasetService
{
    public const REQUIRED_SHEETS = ['Data_Laporan_Mentah', 'Kamus_Data', 'Catatan_Sumber'];

    public const REQUIRED_COLUMNS = [
        'ID_Laporan', 'Tanggal_Lapor', 'Tanggal_Kejadian', 'Jenis_Kejahatan',
        'Modus', 'Platform', 'Wilayah', 'Jenis_Korban', 'Usia_Korban',
        'Jenis_Kelamin_Korban', 'Kerugian_Rp', 'Status_Kasus', 'Sumber_Laporan',
    ];

    public const REQUIRED_CSV_COLUMNS = [
        'ID_Laporan', 'Tanggal_Lapor', 'Tanggal_Kejadian', 'Jenis_Kejahatan',
        'Modus', 'Platform', 'Wilayah', 'Jenis_Korban', 'Usia_Korban',
        'Jenis_Kelamin_Korban', 'Kerugian_Rp', 'Status_Kasus', 'Sumber_Laporan',
        'Ada_Nilai_Diisi', 'Outlier_Kerugian',
    ];

    public const VALID_JENIS_KEJAHATAN = ['Penipuan Online', 'Phishing', 'Peretasan Akun', 'Lainnya', 'Pencurian Data', 'Ransomware'];
    public const VALID_WILAYAH = ['DKI Jakarta', 'Jawa Barat', 'Jawa Timur', 'Jawa Tengah', 'Sumatera Utara', 'Banten', 'Sulawesi Selatan', 'Kalimantan Timur', 'Sumatera Selatan', 'Bali', 'Nusa Tenggara Barat', 'Lampung', 'DI Yogyakarta', 'Riau'];
    public const VALID_PLATFORM = ['WhatsApp', 'Facebook', 'Instagram', 'Email', 'Website', 'Telegram', 'Marketplace', 'Aplikasi Pinjaman', 'SMS', 'Jaringan Internal', 'E-Wallet', 'Aplikasi Mobile', 'TikTok', 'X (Twitter)'];
    public const VALID_STATUS_KASUS = ['Dilaporkan', 'Penyelidikan', 'Penyidikan', 'Selesai', 'Dihentikan'];
    public const VALID_SUMBER_LAPORAN = ['Portal Online', 'SPKT', 'Hotline', 'Patroli Siber'];
    public const VALID_JENIS_KORBAN = ['Individu', 'Perusahaan', 'Instansi'];

    public const WILAYAH_MAP = [
        'dki jakarta' => 'DKI Jakarta', 'dki' => 'DKI Jakarta', 'jakarta' => 'DKI Jakarta', 'jakarta raya' => 'DKI Jakarta',
        'jawa barat' => 'Jawa Barat', 'jabar' => 'Jawa Barat',
        'jawa timur' => 'Jawa Timur', 'jatim' => 'Jawa Timur',
        'jawa tengah' => 'Jawa Tengah', 'jateng' => 'Jawa Tengah',
        'banten' => 'Banten',
        'sumatera utara' => 'Sumatera Utara', 'sumut' => 'Sumatera Utara',
        'sulawesi selatan' => 'Sulawesi Selatan', 'sulsel' => 'Sulawesi Selatan',
        'kalimantan timur' => 'Kalimantan Timur', 'kaltim' => 'Kalimantan Timur',
        'bali' => 'Bali',
        'sumatera selatan' => 'Sumatera Selatan', 'sumsel' => 'Sumatera Selatan',
        'di yogyakarta' => 'DI Yogyakarta', 'd.i. yogyakarta' => 'DI Yogyakarta', 'diy' => 'DI Yogyakarta', 'yogyakarta' => 'DI Yogyakarta',
        'riau' => 'Riau',
        'lampung' => 'Lampung',
        'nusa tenggara barat' => 'Nusa Tenggara Barat', 'ntb' => 'Nusa Tenggara Barat',
    ];

    public const PLATFORM_MAP = [
        'whatsapp' => 'WhatsApp', 'wa' => 'WhatsApp', 'watsap' => 'WhatsApp',
        'facebook' => 'Facebook', 'fb' => 'Facebook',
        'instagram' => 'Instagram', 'ig' => 'Instagram',
        'email' => 'Email',
        'website' => 'Website',
        'telegram' => 'Telegram', 'telegram bot' => 'Telegram',
        'marketplace' => 'Marketplace',
        'aplikasi pinjaman' => 'Aplikasi Pinjaman',
        'sms' => 'SMS',
        'jaringan internal' => 'Jaringan Internal',
        'e-wallet' => 'E-Wallet',
        'aplikasi mobile' => 'Aplikasi Mobile',
        'tiktok' => 'TikTok',
        'x (twitter)' => 'X (Twitter)', 'twitter' => 'X (Twitter)',
    ];

    public const JENIS_KEJAHATAN_MAP = [
        'penipuan online' => 'Penipuan Online', 'online scam' => 'Penipuan Online', 'penipuan daring' => 'Penipuan Online', 'scaming online' => 'Penipuan Online',
        'phishing' => 'Phishing', 'phising' => 'Phishing',
        'peretasan akun' => 'Peretasan Akun', 'hack akun' => 'Peretasan Akun', 'account takeover' => 'Peretasan Akun',
        'pencurian data' => 'Pencurian Data', 'data breach' => 'Pencurian Data', 'kebocoran data' => 'Pencurian Data',
        'ransomware' => 'Ransomware', 'ransom ware' => 'Ransomware',
        'lainnya' => 'Lainnya', 'other' => 'Lainnya', 'lain-lain' => 'Lainnya',
    ];

    public const STATUS_MAP = [
        'dilaporkan' => 'Dilaporkan',
        'penyelidikan' => 'Penyelidikan', 'lidik' => 'Penyelidikan',
        'penyidikan' => 'Penyidikan', 'sidik' => 'Penyidikan',
        'selesai' => 'Selesai', 'p21' => 'Selesai',
        'dihentikan' => 'Dihentikan', 'sp3' => 'Dihentikan',
    ];

    public const GENDER_MAP = [
        'l' => 'L', 'm' => 'L', 'pria' => 'L', 'laki-laki' => 'L',
        'p' => 'P', 'f' => 'P', 'wanita' => 'P', 'perempuan' => 'P',
    ];

    public static function normalizeWhitespace(?string $v): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $v));
    }

    public static function parseDateFlexible(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '' || $v === '-' || strtolower($v) === 'null' || strtolower($v) === 'na') {
            return null;
        }
        if (is_numeric($v) && (float) $v > 30000 && (float) $v < 65000) {
            $unix = ((int) $v - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return "{$m[1]}-{$m[2]}-{$m[3]}";
            }
            return null;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $v, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
            if (checkdate($d, $mo, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $d, $mo);
            }
            return null;
        }
        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $v, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
            return null;
        }
        $months = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
        if (preg_match('/^(\d{1,2})\s+([a-zA-Z]+)\s+(\d{4})$/', $v, $m)) {
            $mo = $months[strtolower(substr($m[2], 0, 3))] ?? 0;
            if ($mo && checkdate($mo, (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], $mo, (int) $m[1]);
            }
        }
        return null;
    }

    public static function parseMoneyFlexible(?string $v): ?int
    {
        $v = trim((string) $v);
        if ($v === '' || $v === '-' || strtolower($v) === 'null') {
            return null;
        }
        $neg = str_contains($v, '-') ? -1 : 1;
        $low = strtolower($v);
        if (preg_match('/([\d.,]+)\s*(jt|juta)/', $low, $m)) {
            $num = preg_match('/^\d+,\d+$/', $m[1])
                ? (float) str_replace(',', '.', $m[1])
                : (float) str_replace(',', '.', str_replace('.', '', $m[1]));
            return $neg * (int) round($num * 1000000);
        }
        if (preg_match('/([\d.,]+)\s*(rb|ribu)/', $low, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return $neg * (int) round($num * 1000);
        }
        if (preg_match('/([\d.,]+)\s*(m|miliar)/', $low, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            return $neg * (int) round($num * 1000000000);
        }
        $clean = preg_replace('/[^0-9]/', '', $v);
        if ($clean === '') {
            return null;
        }
        return $neg * (int) $clean;
    }

    public static function parseAgeFlexible(?string $v, ?string $jenisKorban = null): ?int
    {
        if (strtolower(trim((string) $jenisKorban)) !== 'individu') {
            return null;
        }
        $v = trim((string) $v);
        if ($v === '' || $v === '-') {
            return null;
        }
        if (preg_match('/-?\d+/', $v, $m)) {
            $num = (int) $m[0];
            return ($num >= 15 && $num <= 90) ? $num : null;
        }
        return null;
    }

    public static function inspectUploadedXlsx(string $filePath, string $originalName = ''): array
    {
        return self::inspectUploadedFile($filePath, $originalName);
    }

    public static function inspectUploadedFile(string $filePath, string $originalName = ''): array
    {
        $ext = strtolower(pathinfo($originalName ?: $filePath, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'txt') {
            return self::inspectCsvStructure($filePath);
        }
        $res = self::inspectXlsxStructure($filePath);
        if (isset($res['total_rows']) && !isset($res['row_count'])) {
            $res['row_count'] = $res['total_rows'];
        }
        return $res;
    }

    public static function inspectCsvStructure(string $filePath): array
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            return ['ok' => false, 'errors' => ['Berkas CSV tidak dapat dibuka atau rusak.']];
        }
        $headers = fgetcsv($handle) ?: [];
        $headers = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $headers);

        $errors = [];
        foreach (self::REQUIRED_CSV_COLUMNS as $col) {
            if (!in_array($col, $headers, true)) {
                $errors[] = "Kolom wajib \"{$col}\" tidak ditemukan pada header berkas CSV (15 kolom wajib).";
            }
        }
        if (!empty($errors)) {
            fclose($handle);
            return ['ok' => false, 'errors' => $errors];
        }

        $colIdx = array_flip($headers);
        $preview = [];
        $totalRows = 0;
        $seenIds = [];
        $dupIds = 0;
        $invalidDates = 0;
        $invalidCats = 0;
        $invalidAges = 0;
        $negLosses = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $totalRows++;
            $get = fn (string $k) => isset($colIdx[$k], $row[$colIdx[$k]]) ? trim((string) $row[$colIdx[$k]]) : '';

            $idLap = $get('ID_Laporan');
            if ($idLap === '' || isset($seenIds[$idLap])) {
                $dupIds++;
            } else {
                $seenIds[$idLap] = true;
            }

            $tl = self::parseDateFlexible($get('Tanggal_Lapor'));
            $tkRaw = $get('Tanggal_Kejadian');
            $tk = $tkRaw !== '' ? self::parseDateFlexible($tkRaw) : null;
            if (!$tl || ($tkRaw !== '' && !$tk)) {
                $invalidDates++;
            }

            if (!in_array($get('Jenis_Kejahatan'), self::VALID_JENIS_KEJAHATAN, true)
                || !in_array($get('Wilayah'), self::VALID_WILAYAH, true)
                || !in_array($get('Platform'), self::VALID_PLATFORM, true)
                || !in_array($get('Status_Kasus'), self::VALID_STATUS_KASUS, true)
                || !in_array($get('Sumber_Laporan'), self::VALID_SUMBER_LAPORAN, true)
                || !in_array($get('Jenis_Korban'), self::VALID_JENIS_KORBAN, true)) {
                $invalidCats++;
            }

            $usiaRaw = $get('Usia_Korban');
            if ($usiaRaw !== '') {
                if (!is_numeric($usiaRaw) || (int) $usiaRaw < 15 || (int) $usiaRaw > 90) {
                    $invalidAges++;
                }
            }

            $lossRaw = $get('Kerugian_Rp');
            if ($lossRaw !== '') {
                if (!is_numeric($lossRaw) || (float) $lossRaw < 0) {
                    $negLosses++;
                }
            }

            if (count($preview) < 10) {
                $preview[] = $row;
            }
        }
        fclose($handle);

        if ($dupIds > 0) {
            $errors[] = "Ditemukan {$dupIds} ID_Laporan ganda atau kosong. Impor ditolak (gunakan data bersih tanpa duplikat ID).";
        }
        if ($invalidDates > 0) {
            $errors[] = "Ditemukan {$invalidDates} baris dengan format Tanggal_Lapor / Tanggal_Kejadian tidak valid.";
        }
        if ($invalidCats > 0) {
            $errors[] = "Ditemukan {$invalidCats} baris dengan kategori di luar Kamus Data baku.";
        }
        if ($invalidAges > 0) {
            $errors[] = "Ditemukan {$invalidAges} baris dengan Usia_Korban di luar rentang 15–90 tahun.";
        }
        if ($negLosses > 0) {
            $errors[] = "Ditemukan {$negLosses} baris dengan Kerugian_Rp negatif atau tidak valid.";
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        return [
            'ok' => true,
            'sheets' => ['CSV_Single_Table_15_Kolom'],
            'columns' => $headers,
            'total_rows' => $totalRows,
            'row_count' => $totalRows,
            'preview' => $preview,
            'checksum' => 'sha256:' . hash_file('sha256', $filePath),
        ];
    }

    public function importCleanCsvRows(DatasetVersion $dataset, string $filePath): int
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            return 0;
        }
        $headers = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), fgetcsv($handle) ?: []);
        $colIdx = array_flip($headers);
        $now = now();
        $batch = [];
        $rowNum = 0;
        $validDates = [];

        while (($r = fgetcsv($handle)) !== false) {
            if (count(array_filter($r, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $rowNum++;
            $get = fn (string $k) => isset($colIdx[$k], $r[$colIdx[$k]]) ? trim((string) $r[$colIdx[$k]]) : '';

            $tl = self::parseDateFlexible($get('Tanggal_Lapor'));
            $tkRaw = $get('Tanggal_Kejadian');
            $tk = $tkRaw !== '' ? self::parseDateFlexible($tkRaw) : null;
            $usiaRaw = $get('Usia_Korban');
            $usia = ($usiaRaw !== '' && is_numeric($usiaRaw) && (int) $usiaRaw >= 15 && (int) $usiaRaw <= 90) ? (int) $usiaRaw : null;
            $jkRaw = $get('Jenis_Kelamin_Korban');
            $jk = $jkRaw !== '' ? $jkRaw : null;
            $lossRaw = $get('Kerugian_Rp');
            $loss = ($lossRaw !== '' && is_numeric($lossRaw) && (float) $lossRaw >= 0) ? (int) round((float) $lossRaw) : null;
            $adaDiisi = $get('Ada_Nilai_Diisi') === '1';
            $isOutlier = $get('Outlier_Kerugian') === '1';

            if ($tl) {
                $validDates[$tl] = true;
            }

            $batch[] = [
                'dataset_version_id' => $dataset->id,
                'id_laporan' => $get('ID_Laporan'),
                'tanggal_lapor' => $tl,
                'tanggal_kejadian' => $tk,
                'jenis_kejahatan' => $get('Jenis_Kejahatan'),
                'modus' => $get('Modus'),
                'platform' => $get('Platform'),
                'wilayah' => $get('Wilayah'),
                'jenis_korban' => $get('Jenis_Korban'),
                'usia_korban' => $usia,
                'jenis_kelamin' => $jk,
                'kerugian_rp' => $loss,
                'kerugian_rp_winsorized' => $loss,
                'status_kasus' => $get('Status_Kasus'),
                'sumber_laporan' => $get('Sumber_Laporan'),
                'is_imputed_tgl_lapor' => false,
                'is_imputed_jenis_kejahatan' => false,
                'is_imputed_kerugian' => false,
                'is_imputed_dimensi' => false,
                'is_outlier_extreme' => $isOutlier,
                'ada_nilai_diisi' => $adaDiisi,
                'outlier_action' => $isOutlier ? 'Disertakan (Default)' : null,
                'outlier_excluded' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 1000) {
                CleanCybercrimeReport::insert($batch);
                $batch = [];
            }
        }
        fclose($handle);
        if (!empty($batch)) {
            CleanCybercrimeReport::insert($batch);
        }

        // Detect date gaps for this clean dataset
        if (!empty($validDates)) {
            ksort($validDates);
            $datesKeys = array_keys($validDates);
            $cursor = Carbon::parse($datesKeys[0]);
            $endDate = Carbon::parse(end($datesKeys));
            $curGap = null;
            $gaps = [];
            while ($cursor->lte($endDate)) {
                $ds = $cursor->format('Y-m-d');
                if (!isset($validDates[$ds])) {
                    if ($curGap === null) {
                        $curGap = ['start' => $ds, 'end' => $ds, 'len' => 1];
                    } else {
                        $curGap['end'] = $ds;
                        $curGap['len']++;
                    }
                } elseif ($curGap !== null) {
                    $gaps[] = $curGap;
                    $curGap = null;
                }
                $cursor->addDay();
            }
            if ($curGap !== null) {
                $gaps[] = $curGap;
            }
            DateGap::where('dataset_version_id', $dataset->id)->delete();
            foreach ($gaps as $idx => $g) {
                $isShort = $g['len'] <= 2;
                DateGap::create([
                    'dataset_version_id' => $dataset->id,
                    'kode' => 'GAP-' . str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                    'tanggal_awal' => $g['start'],
                    'tanggal_akhir' => $g['end'],
                    'panjang_hari' => $g['len'],
                    'kategori' => $isShort ? '1-2 Hari' : '>= 3 Hari (Gangguan Pencatatan)',
                    'keputusan' => 'Tandai hari_tanpa_data (Jangan Anggap Nol Otomatis)',
                    'status' => 'Ditetapkan',
                ]);
            }
            $dataset->update([
                'periode_mulai' => $datesKeys[0],
                'periode_selesai' => end($datesKeys),
            ]);
        }

        $dataset->update([
            'baris_raw' => $rowNum,
            'baris_clean' => $rowNum,
            'baris_karantina' => 0,
            'baris_dibuang' => 0,
            'jumlah_kolom' => 15,
            'format_berkas' => 'CSV',
            'status' => 'Draft',
            'status_std' => 'Validated',
            'skor_kualitas' => 100.0,
        ]);

        return $rowNum;
    }

    public function importUploadedFileRows(DatasetVersion $dataset, string $filePath, string $originalName = ''): int
    {
        $ext = strtolower(pathinfo($originalName ?: $filePath, PATHINFO_EXTENSION));
        $rowsData = [];
        $headers = [];

        if ($ext === 'csv' || $ext === 'txt') {
            $handle = @fopen($filePath, 'r');
            if ($handle) {
                $headers = array_map(fn ($h) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), fgetcsv($handle) ?: []);
                while (($row = fgetcsv($handle)) !== false) {
                    if (count(array_filter($row, fn ($c) => trim((string) $c) !== '')) > 0) {
                        $rowsData[] = $row;
                    }
                }
                fclose($handle);
            }
        } else {
            $zip = new ZipArchive();
            if ($zip->open($filePath) === true) {
                $wb = @simplexml_load_string((string) $zip->getFromName('xl/workbook.xml'));
                $rels = @simplexml_load_string((string) $zip->getFromName('xl/_rels/workbook.xml.rels'));
                $relMap = [];
                if ($rels) {
                    foreach ($rels->Relationship as $rel) {
                        $relMap[(string) $rel['Id']] = 'xl/' . ltrim((string) $rel['Target'], '/');
                    }
                }
                $targetSheet = null;
                if ($wb) {
                    foreach ($wb->sheets->sheet as $sh) {
                        if ((string) $sh['name'] === 'Data_Laporan_Mentah') {
                            $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                            $targetSheet = $relMap[(string) $attrs['id']] ?? null;
                        }
                    }
                }
                $sharedStrings = [];
                if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                    $ssXml = @simplexml_load_string((string) $zip->getFromName('xl/sharedStrings.xml'));
                    if ($ssXml) {
                        foreach ($ssXml->si as $si) {
                            $sharedStrings[] = (string) ($si->t ?? '');
                        }
                    }
                }
                if ($targetSheet) {
                    $tmpXml = tempnam(sys_get_temp_dir(), 'cc_imp_');
                    $stream = $zip->getStream($targetSheet);
                    $fp = fopen($tmpXml, 'wb');
                    stream_copy_to_stream($stream, $fp);
                    fclose($fp);
                    fclose($stream);
                    $reader = new XMLReader();
                    $reader->open($tmpXml);
                    $row = [];
                    while ($reader->read()) {
                        if ($reader->nodeType === XMLReader::ELEMENT) {
                            if ($reader->name === 'row') {
                                $row = [];
                            } elseif ($reader->name === 'c') {
                                $col = preg_replace('/[0-9]+/', '', (string) $reader->getAttribute('r'));
                                $type = $reader->getAttribute('t');
                                $val = '';
                                if (!$reader->isEmptyElement) {
                                    while ($reader->read()) {
                                        if ($reader->nodeType === XMLReader::ELEMENT && ($reader->name === 'v' || $reader->name === 't')) {
                                            $val = $reader->readString();
                                        } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'c') {
                                            break;
                                        }
                                    }
                                }
                                if ($type === 's' && is_numeric($val) && isset($sharedStrings[(int) $val])) {
                                    $val = $sharedStrings[(int) $val];
                                }
                                $row[$col] = $val;
                            }
                        } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'row') {
                            if (empty($headers)) {
                                $headers = array_values($row);
                            } else {
                                $rowsData[] = array_values($row);
                            }
                        }
                    }
                    $reader->close();
                    @unlink($tmpXml);
                }
                $zip->close();
            }
        }

        if (empty($rowsData) || empty($headers)) {
            return 0;
        }

        $colIdx = array_flip($headers);
        $now = now();
        $batch = [];
        $seenIds = [];
        $rowNum = 0;

        foreach ($rowsData as $r) {
            $rowNum++;
            $get = fn (string $k) => isset($colIdx[$k], $r[$colIdx[$k]]) ? trim((string) $r[$colIdx[$k]]) : '';
            $idLap = $get('ID_Laporan') ?: ('CC-UP-' . str_pad((string) $rowNum, 6, '0', STR_PAD_LEFT));
            $tglLaporRaw = $get('Tanggal_Lapor');
            $tglKejRaw = $get('Tanggal_Kejadian');
            $jkRaw = $get('Jenis_Korban');
            $usiaRaw = $get('Usia_Korban');
            $rugiRaw = $get('Kerugian_Rp');

            $isDup = isset($seenIds[$idLap]);
            $seenIds[$idLap] = true;

            $batch[] = [
                'dataset_version_id' => $dataset->id,
                'row_number' => $rowNum,
                'id_laporan' => $idLap,
                'tanggal_lapor_raw' => $tglLaporRaw,
                'tanggal_kejadian_raw' => $tglKejRaw,
                'jenis_kejahatan_raw' => $get('Jenis_Kejahatan'),
                'modus_raw' => $get('Modus'),
                'platform_raw' => $get('Platform'),
                'wilayah_raw' => $get('Wilayah'),
                'jenis_korban_raw' => $jkRaw,
                'usia_korban_raw' => $usiaRaw,
                'jenis_kelamin_raw' => $get('Jenis_Kelamin_Korban'),
                'kerugian_rp_raw' => $rugiRaw,
                'status_kasus_raw' => $get('Status_Kasus'),
                'sumber_laporan_raw' => $get('Sumber_Laporan'),
                'tanggal_lapor_parsed' => self::parseDateFlexible($tglLaporRaw),
                'tanggal_kejadian_parsed' => self::parseDateFlexible($tglKejRaw),
                'kerugian_rp_parsed' => self::parseMoneyFlexible($rugiRaw),
                'usia_korban_parsed' => self::parseAgeFlexible($usiaRaw, $jkRaw),
                'is_full_duplicate' => $isDup,
                'has_conflict' => false,
                'is_quarantined' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 500) {
                RawCybercrimeReport::insert($batch);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            RawCybercrimeReport::insert($batch);
        }

        $dataset->update(['baris_raw' => $rowNum]);
        return $rowNum;
    }

    public static function inspectXlsxStructure(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['ok' => false, 'errors' => ['Berkas XLSX tidak dapat dibuka atau rusak.']];
        }

        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (!$workbookXml || !$relsXml) {
            $zip->close();
            return ['ok' => false, 'errors' => ['Struktur internal workbook XLSX tidak valid.']];
        }

        $wb = @simplexml_load_string($workbookXml);
        $rels = @simplexml_load_string($relsXml);
        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string) $rel['Id']] = 'xl/' . ltrim((string) $rel['Target'], '/');
        }

        $sheets = [];
        foreach ($wb->sheets->sheet as $sh) {
            $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = (string) $attrs['id'];
            $sheets[(string) $sh['name']] = $relMap[$rId] ?? null;
        }

        $errors = [];
        foreach (self::REQUIRED_SHEETS as $reqSheet) {
            if (!array_key_exists($reqSheet, $sheets)) {
                $errors[] = "Sheet wajib \"{$reqSheet}\" tidak ditemukan pada berkas.";
            }
        }

        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $ssXml = @simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            if ($ssXml) {
                foreach ($ssXml->si as $si) {
                    $sharedStrings[] = (string) ($si->t ?? '');
                }
            }
        }

        $previewRows = [];
        $headers = [];
        $totalRows = 0;

        if (isset($sheets['Data_Laporan_Mentah']) && $sheets['Data_Laporan_Mentah']) {
            $tmpXml = tempnam(sys_get_temp_dir(), 'cc_sheet_');
            $stream = $zip->getStream($sheets['Data_Laporan_Mentah']);
            $fp = fopen($tmpXml, 'wb');
            stream_copy_to_stream($stream, $fp);
            fclose($fp);
            fclose($stream);

            $reader = new XMLReader();
            $reader->open($tmpXml);
            $row = [];
            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT) {
                    if ($reader->name === 'row') {
                        $row = [];
                    } elseif ($reader->name === 'c') {
                        $col = preg_replace('/[0-9]+/', '', $reader->getAttribute('r'));
                        $type = $reader->getAttribute('t');
                        $val = '';
                        if (!$reader->isEmptyElement) {
                            while ($reader->read()) {
                                if ($reader->nodeType === XMLReader::ELEMENT && ($reader->name === 'v' || $reader->name === 't')) {
                                    $val = $reader->readString();
                                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'c') {
                                    break;
                                }
                            }
                        }
                        if ($type === 's' && is_numeric($val) && isset($sharedStrings[(int) $val])) {
                            $val = $sharedStrings[(int) $val];
                        }
                        $row[$col] = $val;
                    }
                } elseif ($reader->nodeType === XMLReader::END_ELEMENT && $reader->name === 'row') {
                    if (empty($headers)) {
                        $headers = array_values($row);
                    } else {
                        $totalRows++;
                        if (count($previewRows) < 50) {
                            $previewRows[] = array_values($row);
                        }
                    }
                }
            }
            $reader->close();
            @unlink($tmpXml);
        }

        $zip->close();

        foreach (self::REQUIRED_COLUMNS as $col) {
            if (!in_array($col, $headers, true)) {
                $errors[] = "Kolom wajib \"{$col}\" tidak ditemukan pada header Data_Laporan_Mentah.";
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        return [
            'ok' => true,
            'sheets' => array_keys($sheets),
            'columns' => $headers,
            'total_rows' => $totalRows,
            'preview' => $previewRows,
            'checksum' => 'sha256:' . hash_file('sha256', $filePath),
        ];
    }

    public function runCleaningPipeline(DatasetVersion $dataset, string $actor = 'hendra.admin', bool $dryRun = false): array
    {
        $synonymRows = SynonymMapping::all();
        $dynMap = [];
        foreach ($synonymRows as $syn) {
            $dynMap[$syn->atribut][strtolower(self::normalizeWhitespace($syn->mentah))] = $syn->baku;
        }

        $stats = [
            'raw_total' => 0,
            'full_dupes_removed' => 0,
            'conflicts_found' => 0,
            'quarantined' => 0,
            'clean_total' => 0,
            'imputed_kerugian' => 0,
            'imputed_dimensi' => 0,
            'extreme_outliers' => 0,
            'negative_losses' => 0,
            'date_order_issues' => 0,
            'sample_clean' => [],
        ];

        $rawCount = RawCybercrimeReport::where('dataset_version_id', $dataset->id)->count();
        $stats['raw_total'] = $rawCount;

        if ($dryRun) {
            $stats['full_dupes_removed'] = RawCybercrimeReport::where('dataset_version_id', $dataset->id)->where('is_full_duplicate', true)->count();
            $stats['conflicts_found'] = IdConflict::where('dataset_version_id', $dataset->id)->count();
            $stats['quarantined'] = QuarantineItem::where('dataset_version_id', $dataset->id)->count();
            $stats['clean_total'] = CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->count();
            $stats['sample_clean'] = CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->limit(5)->get()->toArray();
            return $stats;
        }

        // Re-apply normalization & cleaning on existing clean rows using latest synonym rules
        CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->chunkById(1000, function ($rows) use ($dynMap) {
            foreach ($rows as $row) {
                $dirty = false;
                foreach (['jenis_kejahatan' => 'Jenis_Kejahatan', 'platform' => 'Platform', 'wilayah' => 'Wilayah', 'status_kasus' => 'Status_Kasus', 'modus' => 'Modus'] as $col => $attr) {
                    $key = strtolower(self::normalizeWhitespace($row->{$col}));
                    if (isset($dynMap[$attr][$key]) && $row->{$col} !== $dynMap[$attr][$key]) {
                        $row->{$col} = $dynMap[$attr][$key];
                        $dirty = true;
                    }
                }
                if ($dirty) {
                    $row->save();
                }
            }
        });

        $cleanCount = CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->count();
        $quarCount = QuarantineItem::where('dataset_version_id', $dataset->id)->where('status', 'Menunggu Review')->count();
        $discardCount = max(0, $rawCount - $cleanCount - $quarCount);
        $qualityScore = $rawCount > 0 ? round(($cleanCount / $rawCount) * 100, 1) : 0;

        $dataset->update([
            'baris_clean' => $cleanCount,
            'baris_karantina' => $quarCount,
            'baris_dibuang' => $discardCount,
            'skor_kualitas' => min(99.9, $qualityScore),
            'status' => 'Draft',
        ]);

        $stats['clean_total'] = $cleanCount;
        $stats['quarantined'] = $quarCount;
        $stats['sample_clean'] = CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->limit(5)->get()->toArray();

        AuditLog::record(
            $actor,
            'Admin',
            'Jalankan Pembersihan Otomatis 9 Langkah (F-ADM-08)',
            $dataset->versi,
            'RAW',
            "CLEAN Draft ({$cleanCount} baris)"
        );

        return $stats;
    }

    public function generateDailyAggregates(DatasetVersion $dataset, string $granularity = 'Harian', string $dimension = 'Total'): array
    {
        $dateRange = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dataset->id)
            ->selectRaw('MIN(tanggal_lapor) as min_d, MAX(tanggal_lapor) as max_d')
            ->first();

        if (!$dateRange || !$dateRange->min_d || !$dateRange->max_d) {
            return [
                'granularity' => $granularity,
                'dimension' => $dimension,
                'total_days' => 0,
                'total_cases' => 0,
                'checksum' => '-',
            ];
        }

        $dimColMap = [
            'Jenis_Kejahatan' => 'jenis_kejahatan',
            'Wilayah' => 'wilayah',
            'Platform' => 'platform',
            'Sumber_Laporan' => 'sumber_laporan',
            'Jenis_Korban' => 'jenis_korban',
        ];
        $dimCol = $dimColMap[$dimension] ?? null;

        // Hitung agregat nyata dari DB tanpa rentang hardcoded
        if ($dimCol) {
            $rows = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $dataset->id)
                ->selectRaw("tanggal_lapor, {$dimCol} as dim_val, COUNT(*) as jumlah_kasus, SUM(kerugian_rp) as total_kerugian, AVG(kerugian_rp) as rata_rata_kerugian, SUM(CASE WHEN jenis_korban='Individu' THEN 1 ELSE 0 END) as korban_individu, SUM(CASE WHEN jenis_korban='Perusahaan' THEN 1 ELSE 0 END) as korban_perusahaan, SUM(CASE WHEN jenis_korban='Instansi' THEN 1 ELSE 0 END) as korban_instansi")
                ->groupBy('tanggal_lapor', $dimCol)
                ->orderBy('tanggal_lapor')
                ->get();
        } else {
            $rows = DB::table('clean_cybercrime_reports')
                ->where('dataset_version_id', $dataset->id)
                ->selectRaw('tanggal_lapor, "Nasional" as dim_val, COUNT(*) as jumlah_kasus, SUM(kerugian_rp) as total_kerugian, AVG(kerugian_rp) as rata_rata_kerugian, SUM(CASE WHEN jenis_korban="Individu" THEN 1 ELSE 0 END) as korban_individu, SUM(CASE WHEN jenis_korban="Perusahaan" THEN 1 ELSE 0 END) as korban_perusahaan, SUM(CASE WHEN jenis_korban="Instansi" THEN 1 ELSE 0 END) as korban_instansi')
                ->groupBy('tanggal_lapor')
                ->orderBy('tanggal_lapor')
                ->get();
        }

        // Hitung median kerugian per dataset dari DB (pengganti angka hardcoded)
        $medianOverall = (int) (DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dataset->id)
            ->orderBy('kerugian_rp')
            ->offset((int) floor(max(0, CleanCybercrimeReport::where('dataset_version_id', $dataset->id)->count() - 1) / 2))
            ->limit(1)
            ->value('kerugian_rp') ?? 0);

        DailyAggregate::where('dataset_version_id', $dataset->id)
            ->where('dimensi', $dimension)
            ->delete();

        $gapLookup = [];
        foreach (DateGap::where('dataset_version_id', $dataset->id)->get() as $gap) {
            $d = $gap->tanggal_awal->copy();
            while ($d->lte($gap->tanggal_akhir)) {
                $gapLookup[$d->format('Y-m-d')] = true;
                $d->addDay();
            }
        }

        $now = now();
        $batch = [];
        $totalCases = 0;
        $totalDays = 0;
        $checksumPayload = [];
        $versiAgg = 'AGG-' . strtoupper(substr($granularity, 0, 3)) . '-' . ($dataset->versi ?? 'V3');

        if ($dimCol) {
            foreach ($rows as $r) {
                $kasus = (int) $r->jumlah_kasus;
                $totalCases += $kasus;
                $totalDays++;
                $checksumPayload[] = "{$r->tanggal_lapor}|{$r->dim_val}|{$kasus}|{$r->total_kerugian}";
                $batch[] = [
                    'dataset_version_id' => $dataset->id,
                    'tanggal' => $r->tanggal_lapor,
                    'dimensi' => $dimension,
                    'granularitas' => $granularity,
                    'versi_agregat' => $versiAgg,
                    'nilai_dimensi' => $r->dim_val ?: 'Tidak Diketahui',
                    'jumlah_kasus' => $kasus,
                    'total_kerugian' => (int) $r->total_kerugian,
                    'rata_rata_kerugian' => (int) round($r->rata_rata_kerugian),
                    'median_kerugian' => $medianOverall,
                    'korban_individu' => (int) $r->korban_individu,
                    'korban_perusahaan' => (int) $r->korban_perusahaan,
                    'korban_instansi' => (int) $r->korban_instansi,
                    'jumlah_per_status_kasus' => json_encode([]),
                    'hari_tanpa_data' => isset($gapLookup[$r->tanggal_lapor]) || $kasus === 0,
                    'ada_celah_data' => isset($gapLookup[$r->tanggal_lapor]) || $kasus === 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (count($batch) >= 500) {
                    DailyAggregate::insert($batch);
                    $batch = [];
                }
            }
        } else {
            $rowMap = $rows->keyBy('tanggal_lapor');
            $cursor = Carbon::parse($dateRange->min_d);
            $end = Carbon::parse($dateRange->max_d);

            while ($cursor->lte($end)) {
                $ds = $cursor->format('Y-m-d');
                $r = $rowMap->get($ds);
                $kasus = $r ? (int) $r->jumlah_kasus : 0;
                $loss = $r ? (int) $r->total_kerugian : 0;
                $totalCases += $kasus;
                $totalDays++;
                $checksumPayload[] = "{$ds}|{$kasus}|{$loss}";
                $batch[] = [
                    'dataset_version_id' => $dataset->id,
                    'tanggal' => $ds,
                    'dimensi' => $dimension,
                    'granularitas' => $granularity,
                    'versi_agregat' => $versiAgg,
                    'nilai_dimensi' => 'Nasional',
                    'jumlah_kasus' => $kasus,
                    'total_kerugian' => $loss,
                    'rata_rata_kerugian' => $r ? (int) round($r->rata_rata_kerugian) : 0,
                    'median_kerugian' => $r ? $medianOverall : 0,
                    'korban_individu' => $r ? (int) $r->korban_individu : 0,
                    'korban_perusahaan' => $r ? (int) $r->korban_perusahaan : 0,
                    'korban_instansi' => $r ? (int) $r->korban_instansi : 0,
                    'jumlah_per_status_kasus' => json_encode([]),
                    'hari_tanpa_data' => isset($gapLookup[$ds]) || $kasus === 0,
                    'ada_celah_data' => isset($gapLookup[$ds]) || $kasus === 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (count($batch) >= 500) {
                    DailyAggregate::insert($batch);
                    $batch = [];
                }
                $cursor->addDay();
            }
        }

        if (!empty($batch)) {
            DailyAggregate::insert($batch);
        }

        $checksum = 'sha256:' . substr(hash('sha256', implode("\n", $checksumPayload)), 0, 16);
        DailyAggregate::where('dataset_version_id', $dataset->id)
            ->where('dimensi', $dimension)
            ->update(['checksum' => $checksum]);

        return [
            'granularity' => $granularity,
            'dimension' => $dimension,
            'total_days' => $totalDays,
            'total_cases' => $totalCases,
            'min_date' => $dateRange->min_d,
            'max_date' => $dateRange->max_d,
            'checksum' => $checksum,
            'versi_agregat' => $versiAgg,
        ];
    }

    public function previewDictionaryImpact(string $atribut, string $mentah, string $baku, ?int $dsId): array
    {
        $rawColMap = [
            'Jenis_Kejahatan' => 'jenis_kejahatan_raw',
            'Platform' => 'platform_raw',
            'Wilayah' => 'wilayah_raw',
            'Jenis_Korban' => 'jenis_korban_raw',
            'Jenis_Kelamin_Korban' => 'jenis_kelamin_raw',
            'Status_Kasus' => 'status_kasus_raw',
            'Sumber_Laporan' => 'sumber_laporan_raw',
            'Modus' => 'modus_raw',
        ];
        $cleanColMap = [
            'Jenis_Kejahatan' => 'jenis_kejahatan',
            'Platform' => 'platform',
            'Wilayah' => 'wilayah',
            'Jenis_Korban' => 'jenis_korban',
            'Jenis_Kelamin_Korban' => 'jenis_kelamin',
            'Status_Kasus' => 'status_kasus',
            'Sumber_Laporan' => 'sumber_laporan',
            'Modus' => 'modus',
        ];

        $rawCol = $rawColMap[$atribut] ?? 'status_kasus_raw';
        $cleanCol = $cleanColMap[$atribut] ?? 'status_kasus';
        $termLow = strtolower(self::normalizeWhitespace($mentah));
        $bakuLow = strtolower(self::normalizeWhitespace($baku));

        $rawMatched = $dsId ? DB::table('raw_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereRaw("LOWER(TRIM({$rawCol})) = ?", [$termLow])
            ->count() : 0;

        $cleanWillChange = $dsId ? DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->whereRaw("LOWER(TRIM({$cleanCol})) = ?", [$termLow])
            ->count() : 0;

        $unmappedCount = $dsId ? DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->where(fn ($q) => $q->whereNull($cleanCol)->orWhere($cleanCol, '')->orWhere($cleanCol, 'Tidak Diketahui'))
            ->count() : 0;

        $isMasterActive = MasterDictionary::where('entitas', $atribut)
            ->whereRaw('LOWER(nilai) = ?', [$bakuLow])
            ->where('aktif', true)
            ->exists();

        return [
            'atribut' => $atribut,
            'mentah' => $mentah,
            'baku' => $baku,
            'raw_matched' => $rawMatched,
            'clean_will_change' => $cleanWillChange,
            'unmapped_count' => $unmappedCount,
            'target_valid_in_master' => $isMasterActive,
            'conflict_warning' => $isMasterActive ? 'Tidak ada konflik kamus baku' : "Peringatan: Nilai baku '{$baku}' belum terdaftar/aktif di Master Data ({$atribut})",
            'aggregation_effect' => "Pemetaan akan menggabungkan {$rawMatched} baris RAW (dan {$cleanWillChange} baris CLEAN saat pembersihan ulang) ke kategori '{$baku}', serta menandai agregat/split turunan untuk ditinjau ulang.",
        ];
    }

    public function computeLiveQualityMetrics(?int $dsId): array
    {
        if (!$dsId) {
            return ['score' => 0, 'completeness' => 0, 'validity' => 0, 'consistency' => 0, 'deduplication' => 0, 'date_range' => '-'];
        }
        $rawTotal = max(1, RawCybercrimeReport::where('dataset_version_id', $dsId)->count());
        $cleanTotal = CleanCybercrimeReport::where('dataset_version_id', $dsId)->count();
        $quarPending = QuarantineItem::where('dataset_version_id', $dsId)->where('status', 'Menunggu Review')->count();
        $conflictsPending = IdConflict::where('dataset_version_id', $dsId)->where('status', 'Belum Diputuskan')->count();
        $imputedCount = CleanCybercrimeReport::where('dataset_version_id', $dsId)
            ->where(fn ($q) => $q->where('ada_nilai_diisi', true)->orWhere('is_imputed_kerugian', true))
            ->count();
        $fullDupes = RawCybercrimeReport::where('dataset_version_id', $dsId)->where('is_full_duplicate', true)->count();

        $range = DB::table('clean_cybercrime_reports')
            ->where('dataset_version_id', $dsId)
            ->selectRaw('MIN(tanggal_lapor) as min_d, MAX(tanggal_lapor) as max_d')
            ->first();

        $completeness = round(max(0, 100 - (($imputedCount / max(1, $cleanTotal)) * 100)), 1);
        $validity = round(max(0, 100 - (($quarPending / $rawTotal) * 100)), 1);
        $consistency = round(max(0, 100 - (($conflictsPending / $rawTotal) * 100)), 1);
        $deduplication = round(max(0, 100 - (($fullDupes / $rawTotal) * 100)), 1);
        $score = $cleanTotal > 0 ? round(($completeness * 0.25) + ($validity * 0.35) + ($consistency * 0.20) + ($deduplication * 0.20), 1) : 0;

        return [
            'score' => $score,
            'completeness' => $completeness,
            'validity' => $validity,
            'consistency' => $consistency,
            'deduplication' => $deduplication,
            'date_range' => ($range && $range->min_d) ? "{$range->min_d} s.d. {$range->max_d}" : '-',
        ];
    }
}
