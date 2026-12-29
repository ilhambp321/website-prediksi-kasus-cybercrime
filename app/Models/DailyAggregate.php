<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyAggregate extends Model
{
    protected $guarded = [];
    protected $casts = [
        'tanggal' => 'date',
        'jumlah_per_status_kasus' => 'array',
        'hari_tanpa_data' => 'boolean',
    ];
}
