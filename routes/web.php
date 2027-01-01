<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDatasetQualityController;
use App\Http\Controllers\Admin\AdminMasterCalendarOpsController;
use App\Http\Controllers\Admin\AdminUserSecurityController;
use App\Http\Controllers\Analis\AnalisBatchController;
use App\Http\Controllers\Analis\AnalisDashboardController;
use App\Http\Controllers\Analis\AnalisExperimentController;
use App\Http\Controllers\Analis\AnalisModelPredictionController;
use App\Http\Controllers\Analis\AnalisPublicationMonitorController;
use App\Http\Controllers\Pimpinan\PimpinanBatchViewController;
use App\Http\Controllers\Pimpinan\PimpinanDashboardController;
use App\Http\Controllers\Pimpinan\PimpinanGovernanceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();
        if ($user->peran === 'Admin' || $user->hasRole('Admin')) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->peran === 'Analis' || $user->hasRole('Analis')) {
            return redirect()->route('analis.beranda');
        }
        if ($user->peran === 'Pimpinan' || $user->hasRole('Pimpinan')) {
            return redirect()->route('pimpinan.dashboard');
        }
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $user = auth()->user();
    if ($user && ($user->peran === 'Admin' || $user->hasRole('Admin'))) {
        return redirect()->route('admin.dashboard');
    }
    if ($user && ($user->peran === 'Analis' || $user->hasRole('Analis'))) {
        return redirect()->route('analis.beranda');
    }
    if ($user && ($user->peran === 'Pimpinan' || $user->hasRole('Pimpinan'))) {
        return redirect()->route('pimpinan.dashboard');
    }
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| ROLE ADMIN (/admin) — 1 PERLU (+ GABUNG Versi) + 6 OPSIONAL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Opsional: Dashboard Admin
    Route::get('/', [AdminDashboardController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [AdminDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AdminDashboardController::class, 'updatePassword'])->name('password.update');

    // Perlu (+ Gabung Versi Dataset & Pratinjau): Unggah 3 Pasang CSV (V1, V2, V3) & Manajemen Versi
    Route::get('/upload', [AdminDatasetQualityController::class, 'upload'])->name('upload');
    Route::post('/upload/inspect', [AdminDatasetQualityController::class, 'inspectUpload'])->name('upload.inspect');
    Route::post('/upload/confirm', [AdminDatasetQualityController::class, 'confirmUpload'])->name('upload.confirm');
    Route::post('/versions/{dataset}/activate', [AdminDatasetQualityController::class, 'activateVersion'])->name('versions.activate');
    Route::post('/versions/{dataset}/archive', [AdminDatasetQualityController::class, 'archiveVersion'])->name('versions.archive');
    Route::get('/versions/{dataset}/download', [AdminDatasetQualityController::class, 'downloadRaw'])->name('versions.download');

    // Opsional: Pengguna, RBAC, Keamanan Akun, Audit Log, Backup & Restore
    Route::get('/users', [AdminUserSecurityController::class, 'users'])->name('users');
    Route::post('/users', [AdminUserSecurityController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminUserSecurityController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/toggle-status', [AdminUserSecurityController::class, 'toggleUserStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/reset-password', [AdminUserSecurityController::class, 'resetUserPassword'])->name('users.reset-password');
    Route::post('/users/{user}/force-logout', [AdminUserSecurityController::class, 'forceLogoutUser'])->name('users.force-logout');

    Route::get('/rbac', [AdminUserSecurityController::class, 'rbac'])->name('rbac');
    Route::post('/rbac', [AdminUserSecurityController::class, 'updateRbac'])->name('rbac.update');
    Route::post('/rbac/test', [AdminUserSecurityController::class, 'testRbacAccess'])->name('rbac.test');

    Route::get('/security', [AdminUserSecurityController::class, 'security'])->name('security');
    Route::post('/security', [AdminUserSecurityController::class, 'updateSecurity'])->name('security.update');

    Route::get('/audit-log', [AdminMasterCalendarOpsController::class, 'auditLog'])->name('audit-log');
    Route::get('/audit-log/export', [AdminMasterCalendarOpsController::class, 'exportAuditLog'])->name('audit-log.export');

    Route::get('/backup-restore', [AdminMasterCalendarOpsController::class, 'backupRestore'])->name('backup-restore');
    Route::post('/backup-restore/backup', [AdminMasterCalendarOpsController::class, 'runBackup'])->name('backup-restore.backup');
    Route::post('/backup-restore/{backup}/verify', [AdminMasterCalendarOpsController::class, 'verifyBackupIntegrity'])->name('backup-restore.verify');
    Route::post('/backup-restore/{backup}/restore', [AdminMasterCalendarOpsController::class, 'runRestore'])->name('backup-restore.restore');
});

/*
|--------------------------------------------------------------------------
| ROLE ANALIS (/analis) — 9 PERLU (+ GABUNG) + 3 OPSIONAL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'analis'])->prefix('analis')->name('analis.')->group(function () {
    // Opsional: Beranda Analis & Profil
    Route::get('/', [AnalisDashboardController::class, 'beranda'])->name('beranda');
    Route::put('/profile', [AnalisDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AnalisDashboardController::class, 'updatePassword'])->name('password.update');

    // Opsional: Eksplorasi Time Series (EDA V1/V2/V3 Terpisah)
    Route::get('/eda-ts', [AnalisModelPredictionController::class, 'edaTs'])->name('eda-ts');
    Route::get('/eda-ts/export', [AnalisModelPredictionController::class, 'exportEda'])->name('eda-ts.export');

    // Perlu (+ Gabung Katalog Fitur & Pratinjau): Rekayasa Fitur (One-Hot + Tahun/Bulan/Minggu_Ke + log1p)
    Route::get('/rekayasa-fitur', [AnalisModelPredictionController::class, 'rekayasaFitur'])->name('rekayasa-fitur');
    Route::post('/rekayasa-fitur', [AnalisModelPredictionController::class, 'saveRekayasaFitur'])->name('rekayasa-fitur.save');

    // Perlu: Pelatihan 12 Model LR & RF + Pengujian TEST & Naive + Evaluasi & Registri Model
    Route::get('/pelatihan-model', [AnalisModelPredictionController::class, 'pelatihanModel'])->name('pelatihan-model');
    Route::post('/pelatihan-model/train', [AnalisModelPredictionController::class, 'trainModel'])->name('pelatihan-model.train');

    Route::get('/pengujian-test', [AnalisExperimentController::class, 'pengujianTest'])->name('pengujian-test');
    Route::post('/pengujian-test/run', [AnalisExperimentController::class, 'runTestEvaluation'])->name('pengujian-test.run');

    Route::get('/evaluasi-model', [AnalisModelPredictionController::class, 'evaluasiModel'])->name('evaluasi-model');
    Route::post('/evaluasi-model/activate', [AnalisModelPredictionController::class, 'activateModel'])->name('evaluasi-model.activate');

    // Perlu: Jalankan Prediksi, Prediksi Mingguan M1–M4, Bulanan (∑ M1–M4), Skenario Proyeksi 2026–2035
    Route::get('/jalankan-prediksi', [AnalisBatchController::class, 'jalankanPrediksi'])->name('jalankan-prediksi');
    Route::post('/jalankan-prediksi', [AnalisBatchController::class, 'runJalankanPrediksi'])->name('jalankan-prediksi.run');
    Route::get('/prediksi-mingguan', [AnalisBatchController::class, 'prediksiMingguan'])->name('prediksi-mingguan');
    Route::get('/prediksi-bulanan', [AnalisBatchController::class, 'prediksiBulanan'])->name('prediksi-bulanan');
    Route::get('/prediksi-tahunan', [AnalisBatchController::class, 'prediksiTahunan'])->name('prediksi-tahunan');
    Route::get('/prediksi/export', [AnalisBatchController::class, 'exportForecastCsv'])->name('prediksi.export');

    // Opsional: Riwayat Prediksi & Batch
    Route::get('/hasil-prediksi', [AnalisModelPredictionController::class, 'hasilPrediksi'])->name('hasil-prediksi');
    Route::get('/laporan-teknis/excel/{batch}', [AnalisBatchController::class, 'exportBatchExcel'])->name('laporan-teknis.excel');

    // Perlu: Review & Publikasi (Alur Sederhana ke Pimpinan)
    Route::get('/review-publikasi', [AnalisPublicationMonitorController::class, 'reviewPublikasi'])->name('review-publikasi');
    Route::post('/review-publikasi/{batch}/publish', [AnalisPublicationMonitorController::class, 'publishPrediksi'])->name('review-publikasi.publish');
    Route::post('/review-publikasi/{batch}/withdraw', [AnalisPublicationMonitorController::class, 'withdrawPrediksi'])->name('review-publikasi.withdraw');
});

/*
|--------------------------------------------------------------------------
| ROLE PIMPINAN (/pimpinan) — 4 PERLU (+ 8 GABUNG) + 2 OPSIONAL
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'pimpinan'])->prefix('pimpinan')->name('pimpinan.')->group(function () {
    // Perlu (+ Gabung Ringkasan, Hasil Pengujian TEST & Kartu Keandalan Model + Filter Wilayah/Platform/Jenis Kejahatan/Jenis Kelamin)
    Route::get('/', [PimpinanDashboardController::class, 'dashboard'])->name('dashboard');
    Route::put('/profile', [PimpinanDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [PimpinanDashboardController::class, 'updatePassword'])->name('password.update');

    // Perlu: Prediksi Mingguan (M1–M4), Bulanan (∑ M1–M4), Skenario Proyeksi 2026–2035 (Total_Kasus & Jumlah_Kerugian_Rp + Grafik)
    Route::get('/prediksi-mingguan', [PimpinanBatchViewController::class, 'prediksiMingguan'])->name('prediksi-mingguan');
    Route::get('/prediksi-bulanan', [PimpinanBatchViewController::class, 'prediksiBulanan'])->name('prediksi-bulanan');
    Route::get('/prediksi-tahunan', [PimpinanBatchViewController::class, 'prediksiTahunan'])->name('prediksi-tahunan');
    Route::get('/prediksi/export', [PimpinanBatchViewController::class, 'exportForecastCsv'])->name('prediksi.export');

    // Opsional: Analisis Tren Historis (2023–2025 terpisah per Dataset V1/V2/V3) & Laporan/Unduhan
    Route::get('/historis', [PimpinanDashboardController::class, 'historis'])->name('historis');
    Route::get('/laporan', [PimpinanGovernanceController::class, 'laporan'])->name('laporan');
    Route::get('/laporan/excel/{batch}', [PimpinanBatchViewController::class, 'exportExcel'])->name('laporan.excel');
    Route::post('/laporan/generate', [PimpinanGovernanceController::class, 'generateLaporan'])->name('laporan.generate');
});

require __DIR__.'/auth.php';
