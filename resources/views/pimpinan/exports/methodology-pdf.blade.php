<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan Metodologi Split TRAIN/TEST ({{ $split?->split_id ?? 'SPL' }})</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 15px; margin-bottom: 2px; color: #0f172a; }
        h2 { font-size: 12px; margin-top: 14px; margin-bottom: 6px; color: #1e3a8a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .meta { color: #475569; margin-bottom: 12px; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 10px; margin-top: 8px; }
    </style>
</head>
<body>
    <h1>Ringkasan Metodologi Pembagian Data Training &amp; Testing (FT-P-16)</h1>
    <div class="meta">
        Dokumen Eksekutif Pimpinan (Read-Only, Tanpa Baris Data Individu) &bull;
        Manifest: {{ $split?->split_id ?? '-' }} ({{ $split?->versi ?? '-' }}) &bull;
        Dicetak: {{ now()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
    </div>

    <div class="box">
        <strong>Ketentuan Transparansi:</strong> Dokumen ini hanya berisi ringkasan metodologi, rentang waktu agregat, status validasi, dan metrik TEST resmi. Tidak memuat <code>ID_Laporan</code> maupun baris observasi individual.
    </div>

    <h2>1. Silsilah Sumber Data &amp; Parameter Pembagian Kronologis</h2>
    <table>
        <tbody>
            <tr><th style="width:36%;">Dataset Bersih Resmi</th><td>{{ $split?->dataset_clean_version ?? ($dataset?->versi ?? '-') }} ({{ $dataset?->nama_berkas ?? '-' }})</td></tr>
            <tr><th>ID Agregat &amp; Dataset Fitur</th><td>{{ $split?->aggregate_id ?? '-' }} / {{ $split?->feature_dataset_id ?? '-' }} ({{ $featureDataset?->n_features ?? 11 }} fitur terawasi)</td></tr>
            <tr><th>Target &amp; Granularitas</th><td>{{ $split?->target ?? 'case_count (Tanggal_Lapor)' }} &bull; {{ $split?->granularitas ?? 'Bulanan' }}</td></tr>
            <tr><th>Metode &amp; Rasio Split</th><td>{{ $split?->metode_split ?? 'Kronologis (Tanpa Shuffle)' }} &bull; Rasio {{ $split?->split_ratio ?? '70:30' }}</td></tr>
            <tr><th>Konteks Lag Awal</th><td>{{ $split?->n_context_lag ?? 12 }} periode (tidak dimasukkan sebagai baris target supervised)</td></tr>
            <tr><th>Data Training (Melatih)</th><td>{{ $split?->n_train ?? 16 }} observasi supervised ({{ $split?->train_start?->format('d M Y') }} s.d. {{ $split?->train_end?->format('d M Y') }})</td></tr>
            <tr><th>Tanggal Cut-Off</th><td>{{ $split?->cut_off_date?->format('d M Y') ?? '-' }} (TRAIN selalu mendahului TEST)</td></tr>
            <tr><th>Data Testing (Menguji)</th><td>{{ $split?->n_test ?? 8 }} observasi supervised ({{ $split?->test_start?->format('d M Y') }} s.d. {{ $split?->test_end?->format('d M Y') }})</td></tr>
            <tr><th>Status Validasi Manifest</th><td>{{ $split?->status ?? 'VALID' }}</td></tr>
        </tbody>
    </table>

    <h2>2. Metrik Model Resmi Teruji pada Split Ini (LR &amp; RF)</h2>
    <table>
        <thead>
            <tr>
                <th>ID Eksperimen</th>
                <th>Algoritma</th>
                <th>Versi</th>
                <th>Status</th>
                <th>TEST MAE</th>
                <th>TEST RMSE</th>
                <th>TEST sMAPE (%)</th>
                <th>TEST R&sup2;</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($experiments as $exp)
                <tr>
                    <td>{{ $exp->experiment_id }}</td>
                    <td>{{ $exp->algoritma }}</td>
                    <td>{{ $exp->versi }}</td>
                    <td>{{ $exp->status }}</td>
                    <td>{{ $exp->test_mae !== null ? number_format((float) $exp->test_mae, 2, ',', '.') : 'Belum diuji' }}</td>
                    <td>{{ $exp->test_rmse !== null ? number_format((float) $exp->test_rmse, 2, ',', '.') : 'Belum diuji' }}</td>
                    <td>{{ $exp->test_smape !== null ? number_format((float) $exp->test_smape, 2, ',', '.') . '%' : 'Belum diuji' }}</td>
                    <td>{{ $exp->test_r2 !== null ? number_format((float) $exp->test_r2, 2, ',', '.') : 'N/A' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada eksperimen teruji yang terkait pada manifest ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>3. Keterbatasan &amp; Catatan Metodologis</h2>
    <p>
        1) Metrik <strong>TEST</strong> mengukur kinerja historis pada periode penahanan dan bukan merupakan jaminan akurasi masa depan.<br>
        2) Prediksi Masa Depan (<strong>forecast</strong>) dipisahkan dari periode pengujian TEST.<br>
        3) Preprocessing (StandardScaler &amp; imputasi median) hanya di-fit pada Data Training guna mencegah kebocoran data (<em>data leakage</em>).
    </p>
</body>
</html>
