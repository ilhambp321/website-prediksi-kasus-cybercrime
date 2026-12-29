<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdConflict extends Model
{
    protected $guarded = [];
    protected $casts = [
        'kolom_beda' => 'array',
        'baris_a' => 'array',
        'baris_b' => 'array',
    ];
}
