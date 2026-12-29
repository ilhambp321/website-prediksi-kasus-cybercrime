<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuarantineItem extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu_keputusan' => 'datetime'];
}
