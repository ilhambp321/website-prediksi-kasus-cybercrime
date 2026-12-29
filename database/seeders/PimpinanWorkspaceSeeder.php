<?php

namespace Database\Seeders;

use App\Models\ExecutiveFavorite;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Database\Seeder;

class PimpinanWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $pimpinan = User::where('peran', 'Pimpinan')->first();

        ExecutiveFavorite::updateOrCreate(['kode' => 'FAV-01'], [
            'user_id' => $pimpinan?->id,
            'nama' => 'Fokus Penipuan Online Nasional (2025)',
            'halaman' => 'dashboard',
            'halaman_label' => 'Dashboard Utama',
            'filter_json' => [
                'periode' => '2025',
                'jenis_kejahatan' => 'Penipuan Online',
                'wilayah' => 'Semua',
                'platform' => 'Semua',
                'jenis_korban' => 'Individu',
            ],
            'dibuat' => '05 Des 2026',
        ]);

        ExecutiveFavorite::updateOrCreate(['kode' => 'FAV-02'], [
            'user_id' => $pimpinan?->id,
            'nama' => 'Monitoring Wilayah DKI Jakarta (14 Provinsi)',
            'halaman' => 'wilayah',
            'halaman_label' => 'Sebaran Wilayah',
            'filter_json' => [
                'periode' => 'Semua',
                'jenis_kejahatan' => 'Semua',
                'wilayah' => 'DKI Jakarta',
                'platform' => 'Semua',
                'jenis_korban' => 'Semua',
            ],
            'dibuat' => '03 Des 2026',
        ]);

        ReportExport::updateOrCreate(['kode' => 'UND-04'], [
            'siapa' => $pimpinan?->username ?? 'teguh.pimpinan',
            'apa' => 'Ringkasan Eksekutif (LR Mingguan Lolos Uji & Skenario Proyeksi 2026-2035)',
            'format' => 'PDF',
            'kapan' => '2026-12-05 11:05:00',
        ]);

        ReportExport::updateOrCreate(['kode' => 'UND-03'], [
            'siapa' => $pimpinan?->username ?? 'teguh.pimpinan',
            'apa' => 'Laporan Publikasi Resmi LR Mingguan & Skenario Proyeksi 2026-2035 (Data Simulasi)',
            'format' => 'Excel (.xlsx)',
            'kapan' => '2026-12-05 09:40:00',
        ]);
    }
}
