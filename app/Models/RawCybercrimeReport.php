<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawCybercrimeReport extends Model
{
    protected $guarded = [];
    protected $casts = [
        'tanggal_lapor_parsed' => 'date',
        'tanggal_kejadian_parsed' => 'date',
        'is_full_duplicate' => 'boolean',
        'has_conflict' => 'boolean',
        'is_quarantined' => 'boolean',
    ];
}
