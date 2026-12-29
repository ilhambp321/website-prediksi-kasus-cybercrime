<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupRecord extends Model
{
    protected $guarded = [];
    protected $casts = ['waktu_backup' => 'datetime'];
}
