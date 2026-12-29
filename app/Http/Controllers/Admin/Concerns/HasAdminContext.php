<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\AnalystModel;
use App\Models\AuditLog;
use App\Models\DatasetVersion;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\DB;

trait HasAdminContext
{
    protected function adminContext(string $activeMenu): array
    {
        $activeDataset = DatasetVersion::where('aktif', true)->orderByDesc('id')->first() ?? DatasetVersion::orderByDesc('id')->first();
        $activeDatasetsCount = DatasetVersion::where('aktif', true)->whereIn('dataset_code', ['V1', 'V2', 'V3'])->count();
        $activeModelsCount = AnalystModel::where('status', 'AKTIF')->count();

        $menuMeta = [
            'dashboard' => ['code' => 'ADM-01', 'label' => 'Dashboard Admin', 'group' => 'Utama'],
            'upload' => ['code' => 'ADM-02', 'label' => 'Unggah & Versi Dataset (V1, V2, V3)', 'group' => 'Manajemen Dataset'],
            'users' => ['code' => 'ADM-03', 'label' => 'Manajemen Pengguna', 'group' => 'Pengguna & Keamanan'],
            'rbac' => ['code' => 'ADM-04', 'label' => 'Peran & Hak Akses (RBAC)', 'group' => 'Pengguna & Keamanan'],
            'security' => ['code' => 'ADM-05', 'label' => 'Keamanan Akun', 'group' => 'Pengguna & Keamanan'],
            'audit-log' => ['code' => 'ADM-06', 'label' => 'Audit Log', 'group' => 'Audit & Pemulihan'],
            'backup-restore' => ['code' => 'ADM-07', 'label' => 'Backup & Restore', 'group' => 'Audit & Pemulihan'],
        ];

        $userLoginHistory = auth()->check()
            ? AuditLog::where('pengguna', auth()->user()->username ?? auth()->user()->email)->orderByDesc('id')->limit(5)->get()
            : collect();

        $totalGroupedRows = DB::table('cybercrime_grouped_records')->count();

        return [
            'activeMenu' => $activeMenu,
            'currentMenuMeta' => $menuMeta[$activeMenu] ?? $menuMeta['dashboard'],
            'activeDataset' => $activeDataset,
            'activeDatasetsCount' => $activeDatasetsCount,
            'activeModelsCount' => $activeModelsCount,
            'totalGroupedRows' => $totalGroupedRows,
            'lastActualFormatted' => '2023–2025 (Minggu 1–4)',
            'userLoginHistory' => $userLoginHistory,
            'timeoutSesiMenit' => (int) SystemSetting::getValue('timeout_sesi_menit', 60),
            'minPasswordLength' => (int) SystemSetting::getValue('panjang_min_sandi', 8),
        ];
    }

    protected function logAudit(string $aksi, string $objek, ?string $sebelum = '-', ?string $sesudah = '-'): void
    {
        $user = auth()->user();
        AuditLog::record(
            $user->username ?? $user->email ?? 'hendra.admin',
            $user->peran ?? 'Admin',
            $aksi,
            $objek,
            $sebelum,
            $sesudah,
            request()->ip()
        );
    }
}
