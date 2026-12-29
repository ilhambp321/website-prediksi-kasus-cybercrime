<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SynonymMapping extends Model
{
    protected $guarded = [];
    protected $casts = ['perlu_konfirmasi' => 'boolean'];
}
