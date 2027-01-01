<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class AuditLog extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu' => 'datetime'];

    public static function record(string $pengguna, string $peran, string $aksi, string $objek, ?string $sebelum = '-', ?string $sesudah = '-', ?string $ip = null): self
    {
        $maxId = (int) (static::max('id') ?? 0);
        $nextNum = $maxId + 1042;
        $kode = 'AUD-' . $nextNum;

        $payload = [
            'kode' => $kode,
            'pengguna' => $pengguna,
            'peran' => $peran,
            'aksi' => $aksi,
            'objek' => $objek,
            'waktu' => now(),
            'ip' => $ip ?? request()?->ip() ?? '10.24.18.101',
            'sebelum' => $sebelum ?? '-',
            'sesudah' => $sesudah ?? '-',
        ];

        try {
            $created = static::create($payload);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE')) {
                $payload['kode'] = 'AUD-' . $nextNum . '-' . strtoupper(bin2hex(random_bytes(2)));
                $created = static::create($payload);
            } else {
                throw $e;
            }
        }

        Cache::forget('audit_user_hist:' . $pengguna);
        Cache::forget('admin_audit_filters');
        return $created;
    }
}
