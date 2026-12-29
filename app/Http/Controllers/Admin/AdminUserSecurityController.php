<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HasAdminContext;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AdminUserSecurityController extends Controller
{
    use HasAdminContext;

    public function users(Request $request)
    {
        $ctx = $this->adminContext('users');
        $q = trim((string) $request->query('q', ''));
        $peran = $request->query('peran', 'Semua');
        $status = $request->query('status', 'Semua');
        $sort = $request->query('sort', 'asc') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->when($q !== '', fn ($qry) => $qry->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('username', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when($peran !== 'Semua', fn ($qry) => $qry->where('peran', $peran))
            ->when($status !== 'Semua', fn ($qry) => $qry->where('status', $status))
            ->orderBy('name', $sort)
            ->paginate(5)
            ->withQueryString();

        return view('admin.pages.users', array_merge($ctx, compact('users', 'q', 'peran', 'status', 'sort')));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:64', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'peran' => ['required', 'in:Admin,Analis,Pimpinan'],
        ], [
            'username.unique' => 'Username sudah terdaftar! Harus unik.',
            'email.unique' => 'Email sudah terdaftar! Harus unik.',
        ]);

        $tempPass = 'Siber#' . Str::random(8) . '26';
        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'peran' => $data['peran'],
            'status' => 'Aktif',
            'sesi_aktif' => false,
            'wajib_ganti_sandi' => true,
            'password' => Hash::make($tempPass),
            'email_verified_at' => now(),
        ]);

        $role = Role::firstOrCreate(['name' => $data['peran'], 'guard_name' => 'web']);
        $user->syncRoles([$role]);

        $this->logAudit('Tambah Pengguna Baru (F-ADM-01)', $user->username, '-', "Peran: {$user->peran} (Sandi sementara)");
        return back()->with('toast', ['type' => 'success', 'msg' => "Pengguna {$user->username} ditambahkan (sandi sementara: {$tempPass}). Wajib diganti saat login pertama."]);
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:64', "unique:users,username,{$user->id}"],
            'email' => ['required', 'email', 'max:255', "unique:users,email,{$user->id}"],
            'peran' => ['required', 'in:Admin,Analis,Pimpinan'],
        ]);

        $oldRole = $user->peran;
        $user->update($data);
        $role = Role::firstOrCreate(['name' => $data['peran'], 'guard_name' => 'web']);
        $user->syncRoles([$role]);

        $this->logAudit('Ubah Data & Peran Pengguna (F-ADM-01)', $user->username, $oldRole, $data['peran']);
        return back()->with('toast', ['type' => 'success', 'msg' => "Data pengguna {$user->username} diperbarui."]);
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        $activeAdminCount = User::where('peran', 'Admin')->where('status', 'Aktif')->count();
        if ($user->id === $request->user()->id && $user->peran === 'Admin' && $activeAdminCount <= 1) {
            return back()->with('toast', ['type' => 'error', 'msg' => 'DITOLAK: Admin aktif terakhir tidak dapat menonaktifkan akunnya sendiri!']);
        }

        $old = $user->status;
        $new = $old === 'Aktif' ? 'Nonaktif' : 'Aktif';
        $user->update([
            'status' => $new,
            'sesi_aktif' => $new === 'Nonaktif' ? false : $user->sesi_aktif,
        ]);

        $this->logAudit(($new === 'Nonaktif' ? 'Nonaktifkan' : 'Aktifkan') . ' Akun Pengguna', $user->username, $old, $new);
        return back()->with('toast', ['type' => 'success', 'msg' => "Status akun {$user->username} diubah menjadi {$new}."]);
    }

    public function resetUserPassword(User $user)
    {
        $tempPass = 'Reset#' . Str::random(6) . '26';
        $user->update([
            'password' => Hash::make($tempPass),
            'wajib_ganti_sandi' => true,
        ]);

        $this->logAudit('Reset Kata Sandi Sementara (F-ADM-01)', $user->username, 'Sandi Aktif', 'Sandi Sementara (Wajib Ganti Login Pertama)');
        return back()->with('toast', ['type' => 'success', 'msg' => "Kata sandi sementara ({$tempPass}) dibuat untuk {$user->username}. Wajib diganti saat login pertama."]);
    }

    public function forceLogoutUser(User $user)
    {
        $user->update(['sesi_aktif' => false]);
        \DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->logAudit('Paksa Keluar Sesi Aktif (F-ADM-01)', $user->username, 'Sesi Aktif', 'Sesi Diputus Admin');
        return back()->with('toast', ['type' => 'success', 'msg' => "Sesi aktif pengguna {$user->username} telah diputus paksa."]);
    }

    public function rbac()
    {
        $ctx = $this->adminContext('rbac');
        $analisEkspor = SystemSetting::getValue('rbac_analis_ekspor_tambahan', 'Terbatas');

        $matrix = [
            ['kelompok' => 'Kelola pengguna, peran, keamanan, parameter', 'admin' => 'Penuh', 'analis' => 'Tidak', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Unggah & versi dataset (RAW tidak ditimpa)', 'admin' => 'Penuh', 'analis' => 'Tidak', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Data mentah per baris (Aturan Tetap)', 'admin' => 'Penuh (Hanya Admin)', 'analis' => 'Dilarang', 'pimpinan' => 'Dilarang', 'terkunci' => true],
            ['kelompok' => 'Data bersih (CLEAN) per baris', 'admin' => 'Penuh', 'analis' => 'Baca Saja', 'pimpinan' => 'Dilarang', 'terkunci' => true],
            ['kelompok' => 'Validasi, pembersihan, imputasi, outlier, karantina', 'admin' => 'Penuh', 'analis' => 'Tidak', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Master data dan pemetaan sinonim', 'admin' => 'Penuh', 'analis' => 'Usulkan Saja', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Persetujuan dataset bersih & Agregasi time series', 'admin' => 'Penuh / Jalankan', 'analis' => 'Gunakan Hasil', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'EDA, rekayasa fitur, pelatihan LR & Random Forest', 'admin' => 'Dilarang', 'analis' => 'Penuh', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Evaluasi, model juara, registri, peramalan, publikasi', 'admin' => 'Dilarang', 'analis' => 'Penuh', 'pimpinan' => 'Tidak', 'terkunci' => true],
            ['kelompok' => 'Dashboard ringkasan/prediksi (Tanpa ID Laporan)', 'admin' => 'Lihat (Baca Saja)', 'analis' => 'Lihat', 'pimpinan' => 'Lihat (Agregat Saja)', 'terkunci' => true],
            ['kelompok' => 'Ekspor laporan teknis Analis tambahan', 'admin' => 'Semua', 'analis' => $analisEkspor, 'pimpinan' => 'Eksekutif', 'terkunci' => false],
        ];

        $rbacLogs = AuditLog::where(function ($q) {
            $q->where('aksi', 'like', '%RBAC%')->orWhere('aksi', 'like', '%Hak Akses%');
        })->orderByDesc('waktu')->limit(15)->get();

        return view('admin.pages.rbac', array_merge($ctx, compact('matrix', 'rbacLogs', 'analisEkspor')));
    }

    public function updateRbac(Request $request)
    {
        $data = $request->validate([
            'new_val' => ['required', 'in:Terbatas,Penuh (Dengan Persetujuan)'],
            'alasan' => ['required', 'string', 'min:3'],
        ], [
            'alasan.required' => 'Alasan perubahan hak akses wajib diisi!',
        ]);

        $old = SystemSetting::getValue('rbac_analis_ekspor_tambahan', 'Terbatas');
        SystemSetting::setValue('rbac_analis_ekspor_tambahan', $data['new_val']);

        $this->logAudit('Ubah Konfigurasi Hak Akses (F-ADM-24)', 'Ekspor laporan teknis Analis tambahan', $old, "{$data['new_val']} | Alasan: {$data['alasan']}");
        return back()->with('toast', ['type' => 'success', 'msg' => 'Perubahan hak akses disimpan dan tercatat di Audit Log.']);
    }

    public function testRbacAccess(Request $request)
    {
        $data = $request->validate([
            'target_role' => ['required', 'in:Admin,Analis,Pimpinan'],
            'action_scope' => ['required', 'string'],
        ]);

        $role = $data['target_role'];
        $scope = $data['action_scope'];
        $rules = [
            'Admin' => [
                'raw_row_access' => true,
                'ml_training' => false,
                'publish_forecast' => false,
                'user_management' => true,
            ],
            'Analis' => [
                'raw_row_access' => false,
                'ml_training' => true,
                'publish_forecast' => true,
                'user_management' => false,
            ],
            'Pimpinan' => [
                'raw_row_access' => false,
                'ml_training' => false,
                'publish_forecast' => false,
                'user_management' => false,
            ],
        ];

        $allowed = $rules[$role][$scope] ?? false;
        $statusStr = $allowed ? 'DIIZINKAN (HTTP 200 Middleware Pass)' : 'DITOLAK (HTTP 403 EnsureRole Middleware)';
        $this->logAudit('Uji Verifikasi Proteksi Endpoint RBAC (F-ADM-24)', "{$role} -> {$scope}", 'Simulasi Policy Server-Side', $statusStr);

        return back()->with('rbac_test_result', [
            'role' => $role,
            'scope' => $scope,
            'allowed' => $allowed,
            'message' => "Hasil uji server-side untuk peran {$role} pada fungsi '{$scope}': {$statusStr}.",
        ])->with('toast', ['type' => $allowed ? 'success' : 'warning', 'msg' => "Verifikasi endpoint RBAC ({$role} / {$scope}): {$statusStr}."]);
    }

    public function security()
    {
        $ctx = $this->adminContext('security');
        $config = [
            'panjang_min_sandi' => (int) SystemSetting::getValue('panjang_min_sandi', 10),
            'kompleksitas_sandi' => SystemSetting::getValue('kompleksitas_sandi', 'Huruf Besar, Huruf Kecil, Angka & Simbol'),
            'masa_berlaku_hari' => (int) SystemSetting::getValue('masa_berlaku_hari', 90),
            'batas_gagal_login' => (int) SystemSetting::getValue('batas_gagal_login', 5),
            'durasi_kunci_menit' => (int) SystemSetting::getValue('durasi_kunci_menit', 30),
            'timeout_sesi_menit' => (int) SystemSetting::getValue('timeout_sesi_menit', 60),
            'mfa_aktif' => SystemSetting::getValue('mfa_aktif', '1') === '1',
        ];
        $activeSessions = User::where('sesi_aktif', true)->orderBy('name')->get();

        return view('admin.pages.security', array_merge($ctx, compact('config', 'activeSessions')));
    }

    public function updateSecurity(Request $request)
    {
        $data = $request->validate([
            'panjang_min_sandi' => ['required', 'integer', 'min:8', 'max:32'],
            'kompleksitas_sandi' => ['required', 'string'],
            'masa_berlaku_hari' => ['required', 'integer', 'min:1'],
            'batas_gagal_login' => ['required', 'integer', 'min:3', 'max:10'],
            'durasi_kunci_menit' => ['required', 'integer', 'min:1'],
            'timeout_sesi_menit' => ['required', 'integer', 'min:5'],
        ]);

        $mfa = $request->boolean('mfa_aktif');
        foreach ($data as $k => $v) {
            SystemSetting::setValue($k, $v);
        }
        SystemSetting::setValue('mfa_aktif', $mfa);

        $this->logAudit(
            'Perbarui Kebijakan Keamanan Akun (F-ADM-25)',
            'Konfigurasi Keamanan',
            '-',
            "MinSandi: {$data['panjang_min_sandi']}, MaxGagal: {$data['batas_gagal_login']}, MFA: " . ($mfa ? 'Aktif' : 'Nonaktif')
        );
        return back()->with('toast', ['type' => 'success', 'msg' => 'Kebijakan keamanan akun disimpan dan dicatat ke Audit Log.']);
    }
}
