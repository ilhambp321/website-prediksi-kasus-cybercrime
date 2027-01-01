<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->status === 'Nonaktif') {
            auth()->logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda berstatus Nonaktif. Hubungi Administrator Sistem.',
            ]);
        }

        if ($user->peran !== 'Admin' && !$user->hasRole('Admin')) {
            AuditLog::record(
                $user->username ?? $user->email,
                $user->peran ?? 'User',
                'Percobaan Akses Ditolak (RBAC)',
                $request->path(),
                'Role: ' . ($user->peran ?? 'Non-Admin'),
                '403 Forbidden - Khusus Admin'
            );
            abort(403, 'Akses ditolak. Halaman ini khusus peran Admin Sistem (RBAC).');
        }

        return $next($request);
    }
}
