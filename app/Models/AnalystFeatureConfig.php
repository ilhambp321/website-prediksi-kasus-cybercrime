<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystFeatureConfig extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tren' => 'boolean',
        'kalender' => 'boolean',
        'peristiwa_admin' => 'boolean',
        'lag' => 'boolean',
        'rolling' => 'boolean',
        'standard_scaler' => 'boolean',
    ];
}
