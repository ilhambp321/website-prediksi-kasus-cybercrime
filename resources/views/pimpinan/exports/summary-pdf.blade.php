<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; margin-bottom: 4px; }
        .note { background: #fef3c7; border: 1px solid #f59e0b; padding: 8px; margin: 10px 0; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #0f172a; color: #fff; font-size: 10px; }
        .num { text-align: right; }
    </style>
</head>
<body>
    <h1>Ringkasan Proyeksi Cybercrime (2026–2035) — {{ $datasetCode }}</h1>
    <div><strong>Sudut Pandang:</strong> {{ $spec['label'] }}</div>
    <div><strong>Batch Publikasi:</strong> {{ $batch?->batch_id ?? '-' }}</div>

    <div class="note">
        <strong>Catatan Metodologis:</strong> Output 2026–2035 berlabel <strong>Proyeksi / Skenario</strong> karena data historis mencakup 2023–2025. Dataset V1, V2, dan V3 tidak dijumlahkan antar-dataset.
    </div>

    <table>
        <thead>
            <tr>
                <th>Tahun</th>
                <th class="num">LR: Total Kasus</th>
                <th class="num">RF: Total Kasus</th>
                <th class="num">LR: Kerugian (Rp)</th>
                <th class="num">RF: Kerugian (Rp)</th>
                <th>Klasifikasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($yearly as $r)
                <tr>
                    <td>{{ $r['tahun'] }}</td>
                    <td class="num">{{ number_format($r['lr_kasus'], 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($r['rf_kasus'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($r['lr_kerugian_rp'], 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($r['rf_kerugian_rp'], 0, ',', '.') }}</td>
                    <td>Proyeksi / Skenario</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
