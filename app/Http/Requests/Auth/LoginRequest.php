<?php

namespace App\Http\Requests\Auth;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $loginInput = trim((string) $this->input('email'));
        $field = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $loginInput)->first();
        $maxAttempts = (int) SystemSetting::getValue('batas_gagal_login', 5);
        $lockMinutes = (int) SystemSetting::getValue('durasi_kunci_menit', 30);

        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            $mins = max(1, (int) now()->diffInMinutes($user->locked_until));
            throw ValidationException::withMessages([
                'email' => "Akun dikunci sementara selama {$mins} menit karena melebihi batas {$maxAttempts}x percobaan gagal.",
            ]);
        }

        if ($user && $user->status === 'Nonaktif') {
            throw ValidationException::withMessages([
                'email' => 'Akun berstatus Nonaktif dan tidak dapat mengakses sistem.',
            ]);
        }

        if (!Auth::attempt([$field => $loginInput, 'password' => $this->input('password')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            if ($user) {
                $fails = $user->failed_login_attempts + 1;
                $updates = ['failed_login_attempts' => $fails];
                if ($fails >= $maxAttempts) {
                    $updates['locked_until'] = now()->addMinutes($lockMinutes);
                    AuditLog::record($user->username, $user->peran, 'Akun Terkunci Otomatis (RBAC)', 'Sesi Autentikasi', 'Aktif', "Terkunci {$lockMinutes} menit");
                }
                $user->update($updates);
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $loggedUser */
        $loggedUser = Auth::user();
        $loggedUser->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'sesi_aktif' => true,
            'last_login_at' => now(),
            'last_login_ip' => $this->ip(),
        ]);

        AuditLog::record(
            $loggedUser->username ?? $loggedUser->email,
            $loggedUser->peran ?? 'Admin',
            'Login Berhasil (RBAC ' . ($loggedUser->peran ?? 'Admin') . ')',
            'Sesi Autentikasi',
            'Logged Out',
            'Logged In (WIB)',
            $this->ip()
        );
    }

    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->ip());
    }
}
