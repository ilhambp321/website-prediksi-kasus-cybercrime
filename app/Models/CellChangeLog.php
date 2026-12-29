<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CellChangeLog extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu_ubah' => 'datetime'];
}
