<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        if ($user && ($user->hasRole('Admin') || $user->peran === 'Admin')) {
            return redirect()->intended(route('admin.dashboard', absolute: false));
        }
        if ($user && ($user->hasRole('Analis') || $user->peran === 'Analis')) {
            return redirect()->intended(route('analis.beranda', absolute: false));
        }
        if ($user && ($user->hasRole('Pimpinan') || $user->peran === 'Pimpinan')) {
            return redirect()->intended(route('pimpinan.dashboard', absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $user->update(['sesi_aktif' => false]);
            AuditLog::record(
                $user->username ?? $user->email,
                $user->peran ?? 'Admin',
                'Logout Pengguna',
                'Sesi Autentikasi',
                'Logged In',
                'Logged Out',
                $request->ip()
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
