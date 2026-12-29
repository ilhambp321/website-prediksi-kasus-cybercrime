<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystModel extends Model
{
    protected $guarded = [];

    protected $casts = [
        'smape' => 'float',
        'rmse' => 'float',
        'mae' => 'float',
        'r2' => 'float',
        'bias' => 'float',
        'seed' => 'integer',
        'usia_hari' => 'integer',
        'feature_columns_json' => 'array',
        'training_metrics_json' => 'array',
    ];
}
