<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionWomForecast extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'minggu_ke' => 'integer',
        'jumlah_hari' => 'integer',
        'laju_harian' => 'float',
        'kasus' => 'integer',
        'batas_bawah' => 'integer',
        'batas_atas' => 'integer',
        'boleh_publikasi' => 'boolean',
    ];
}
