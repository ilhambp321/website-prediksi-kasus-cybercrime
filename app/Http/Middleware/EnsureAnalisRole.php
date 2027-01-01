<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnalisRole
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

        if ($user->peran !== 'Analis' && !$user->hasRole('Analis')) {
            AuditLog::record(
                $user->username ?? $user->email,
                $user->peran ?? 'User',
                'Percobaan Akses Ditolak (RBAC Analis)',
                $request->path(),
                'Role: ' . ($user->peran ?? 'Non-Analis'),
                '403 Forbidden - Khusus Analis'
            );
            abort(403, 'Akses ditolak. Halaman ini khusus peran Analis Sistem (RBAC).');
        }

        return $next($request);
    }
}
