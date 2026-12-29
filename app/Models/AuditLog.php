<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu' => 'datetime'];

    public static function record(string $pengguna, string $peran, string $aksi, string $objek, ?string $sebelum = '-', ?string $sesudah = '-', ?string $ip = null): self
    {
        $maxId = (int) (static::max('id') ?? 0);
        $nextNum = $maxId + 1042;
        $kode = 'AUD-' . $nextNum;
        while (static::where('kode', $kode)->exists()) {
            $nextNum++;
            $kode = 'AUD-' . $nextNum;
        }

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
            return static::create($payload);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate')) {
                $payload['kode'] = 'AUD-' . $nextNum . '-' . strtoupper(bin2hex(random_bytes(2)));
                return static::create($payload);
            }
            throw $e;
        }
    }
}
