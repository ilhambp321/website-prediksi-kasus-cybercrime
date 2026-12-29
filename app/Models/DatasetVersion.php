<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatasetVersion extends Model
{
    protected $guarded = [];

    protected $casts = [
        'waktu_unggah' => 'datetime',
        'waktu_setuju' => 'datetime',
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'tanggal_berlaku' => 'date',
        'aktif' => 'boolean',
        'dimensi_kolom' => 'array',
        'agregat_terkait' => 'array',
        'model_terkait' => 'array',
        'skor_kualitas' => 'float',
    ];

    public function rawReports()
    {
        return $this->hasMany(RawCybercrimeReport::class);
    }

    public function cleanReports()
    {
        return $this->hasMany(CleanCybercrimeReport::class);
    }

    public function quarantineItems()
    {
        return $this->hasMany(QuarantineItem::class);
    }

    public function idConflicts()
    {
        return $this->hasMany(IdConflict::class);
    }

    public function dateGaps()
    {
        return $this->hasMany(DateGap::class);
    }
}
