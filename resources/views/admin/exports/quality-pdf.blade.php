<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul ?? 'Laporan Kualitas Data Cybercrime' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; margin-bottom: 4px; color: #0f172a; }
        .meta { color: #475569; margin-bottom: 16px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $judul ?? 'Laporan Kualitas Data & Kepatuhan Kamus_Data' }}</h1>
    <div class="meta">
        Sistem Prediksi Kasus Cybercrime &bull; Versi Dataset: {{ $dataset->versi ?? 'v3.2-2025Q4' }} &bull;
        Dicetak: {{ now()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
    </div>
    <table>
        <thead>
            <tr>
                <th>Indikator</th>
                <th>Nilai Terukur</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Nama Berkas Sumber</td><td>{{ $dataset->nama_berkas ?? '-' }}</td></tr>
            <tr><td>Status Dataset</td><td>{{ $dataset->status ?? '-' }}</td></tr>
            <tr><td>Jumlah Baris RAW</td><td>{{ number_format($dataset->baris_raw ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Jumlah Baris CLEAN</td><td>{{ number_format($dataset->baris_clean ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Baris Karantina</td><td>{{ number_format($dataset->baris_karantina ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Baris Dibuang</td><td>{{ number_format($dataset->baris_dibuang ?? 0, 0, ',', '.') }}</td></tr>
            <tr><td>Skor Kualitas Data</td><td>{{ $dataset->skor_kualitas ?? 0 }}%</td></tr>
        </tbody>
    </table>
</body>
</html>
