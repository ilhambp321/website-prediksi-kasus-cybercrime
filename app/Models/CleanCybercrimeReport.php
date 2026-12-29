<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CleanCybercrimeReport extends Model
{
    protected $guarded = [];
    protected $casts = [
        'tanggal_lapor' => 'date',
        'tanggal_kejadian' => 'date',
        'is_imputed_tgl_lapor' => 'boolean',
        'is_imputed_jenis_kejahatan' => 'boolean',
        'is_imputed_kerugian' => 'boolean',
        'is_imputed_dimensi' => 'boolean',
        'is_outlier_extreme' => 'boolean',
        'ada_nilai_diisi' => 'boolean',
        'outlier_excluded' => 'boolean',
    ];
}
