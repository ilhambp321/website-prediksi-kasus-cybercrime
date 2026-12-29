<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupedForecast extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'minggu_ke' => 'integer',
        'jumlah_hari' => 'integer',
        'pred_kasus' => 'float',
        'pred_kerugian_rp' => 'float',
        'boleh_publikasi' => 'boolean',
    ];
}
