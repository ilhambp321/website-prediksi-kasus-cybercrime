<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestoreRecord extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu_restore' => 'datetime'];
}
