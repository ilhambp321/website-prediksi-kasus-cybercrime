<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemJob extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu_mulai' => 'datetime'];
}
