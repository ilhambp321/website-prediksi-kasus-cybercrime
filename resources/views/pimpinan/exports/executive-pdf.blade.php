<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul ?? 'Laporan Eksekutif Cybercrime (FT-P-12)' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 15px; margin-bottom: 3px; color: #0f172a; }
        h2 { font-size: 11.5px; margin-top: 13px; margin-bottom: 5px; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 2px; }
        .meta { color: #475569; margin-bottom: 10px; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .warn { background: #fffbeb; border: 1px solid #fde68a; padding: 7px 9px; margin-top: 8px; }
    </style>
</head>
<body>
    <h1>{{ $judul ?? 'Ringkasan Eksekutif & Evaluasi Model Prediksi Cybercrime' }}</h1>
    <div class="meta">
        Catatan: <strong>Data Simulasi (2023&ndash;2025)</strong> &bull;
        Jenis Laporan: {{ $jenis ?? 'Ringkasan Eksekutif' }} &bull;
        Cakupan Periode: {{ $periode ?? '-' }} &bull;
        Tanggal Data Terakhir: {{ $lastActualFormatted ?? ($dataset?->periode_selesai?->format('d M Y') ?? '-') }} &bull;
        Dicetak: {{ now()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
    </div>

    <h2>1. Identitas Sumber, Split TRAIN/TEST &amp; Publikasi Resmi</h2>
    <table>
        <tbody>
            <tr><th style="width:36%;">Dataset Sumber &amp; Versi</th><td>{{ $dataset?->versi ?? 'v3.2-2025Q4' }} ({{ $dataset?->nama_berkas ?? '-' }}) &bull; {{ number_format($dataset?->baris_clean ?? 0, 0, ',', '.') }} kasus terverifikasi</td></tr>
            <tr><th>Publikasi Resmi</th><td>{{ $published?->kode ?? 'PRD-2026-01' }} ({{ $published?->versi ?? 'v1.0' }}) &bull; Status: {{ $published?->status ?? 'DIPUBLIKASI' }} &bull; Waktu: {{ $published?->waktu ?? '-' }}</td></tr>
            <tr><th>Target &amp; Granularitas</th><td>{{ $split?->target ?? 'case_count (Tanggal_Lapor)' }} &bull; {{ $split?->granularitas ?? 'Bulanan' }}</td></tr>
            <tr><th>Pembagian Kronologis (Split)</th><td>{{ $split?->split_id ?? 'SPL-2026-01' }} &bull; Rasio {{ $split?->split_ratio ?? '70:30' }} &bull; Cut-off {{ $split?->cut_off_date?->format('d M Y') ?? '-' }} ({{ $split?->n_train ?? 16 }} TRAIN / {{ $split?->n_test ?? 8 }} TEST)</td></tr>
            <tr><th>Model Aktif</th><td>{{ $activeModel?->jenis ?? 'Random Forest Regressor' }} ({{ $activeModel?->kode ?? 'MDL-RF-04' }} / {{ $activeModel?->versi ?? 'v2.4' }})</td></tr>
        </tbody>
    </table>

    <h2>2. Komparasi Kinerja Out-of-Sample pada Data Testing (LR vs RF)</h2>
    <table>
        <thead>
            <tr>
                <th>Model (Eksperimen)</th>
                <th>Status</th>
                <th>TRAIN sMAPE</th>
                <th>TEST MAE</th>
                <th>TEST RMSE</th>
                <th>TEST sMAPE</th>
                <th>TEST R&sup2;</th>
                <th>Gap TRAIN-TEST</th>
            </tr>
        </thead>
        <tbody>
            @foreach ([$rfExp, $lrExp] as $exp)
                @if ($exp)
                    <tr>
                        <td>{{ $exp->algoritma }} ({{ $exp->experiment_id }})</td>
                        <td>{{ $exp->status }}</td>
                        <td>{{ $exp->train_smape !== null ? number_format((float) $exp->train_smape, 2, ',', '.') . '%' : '-' }}</td>
                        <td>{{ $exp->test_mae !== null ? number_format((float) $exp->test_mae, 2, ',', '.') : 'Belum diuji' }}</td>
                        <td>{{ $exp->test_rmse !== null ? number_format((float) $exp->test_rmse, 2, ',', '.') : 'Belum diuji' }}</td>
                        <td>{{ $exp->test_smape !== null ? number_format((float) $exp->test_smape, 2, ',', '.') . '%' : 'Belum diuji' }}</td>
                        <td>{{ $exp->test_r2 !== null ? number_format((float) $exp->test_r2, 2, ',', '.') : 'N/A' }}</td>
                        <td>{{ $exp->gap_smape ?? '-' }} ({{ $exp->overfitting_level ?? '-' }})</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <h2>3. Proyeksi Masa Depan Terpublikasi (Hanya Model Lolos Gerbang Kelayakan)</h2>
    <table>
        <thead>
            <tr>
                <th>Periode Forecast (LR Mingguan)</th>
                <th>Linear Regression (Lolos Uji)</th>
                <th>Batas Bawah 95%</th>
                <th>Batas Atas 95%</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($eligibleWeekly ?? [] as $row)
                <tr>
                    <td>{{ $row['periode'] }}</td>
                    <td>{{ number_format($row['lr'] ?? 0, 0, ',', '.') }} kasus</td>
                    <td>{{ number_format($row['bawah'] ?? 0, 0, ',', '.') }}</td>
                    <td>{{ number_format($row['atas'] ?? 0, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada baris proyeksi lolos gerbang yang tersedia.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="warn">
        <strong>Catatan Keterbatasan &amp; Definisi Metrik:</strong>
        {{ $published?->keterbatasan ?? 'Metrik TEST mengukur kinerja historis dan bukan jaminan akurasi masa depan.' }}
        Dokumen ini hanya memuat data agregat &amp; ringkasan hasil resmi tanpa baris laporan individu maupun subset mentah TRAIN/TEST.
    </div>
</body>
</html>
