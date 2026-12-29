<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystExperiment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'test_predictions_json' => 'array',
        'lr_diagnostics_json' => 'array',
        'feature_importances_json' => 'array',
        'is_simulation' => 'boolean',
        'beats_baseline' => 'boolean',
        'diff_mode' => 'boolean',
        'test_mape' => 'float',
        'baseline_naive_smape' => 'float',
        'baseline_naive_mae' => 'float',
        'baseline_naive_rmse' => 'float',
    ];

    public function datasetSplit()
    {
        return $this->belongsTo(DatasetSplit::class);
    }

    public function analystModel()
    {
        return $this->belongsTo(AnalystModel::class);
    }
}
