<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DateGap extends Model
{
    protected $guarded = [];
    protected $casts = [
        'tanggal_awal' => 'date',
        'tanggal_akhir' => 'date',
    ];
}
