<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterDictionary extends Model
{
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];
}
