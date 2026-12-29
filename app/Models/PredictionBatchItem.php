<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionBatchItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'training_start' => 'date',
        'training_end' => 'date',
        'testing_start' => 'date',
        'testing_end' => 'date',
        'eval_metrics_json' => 'array',
        'lolos_baseline_naive' => 'boolean',
        'smape_test' => 'float',
        'boleh_publikasi' => 'boolean',
        'alasan_penolakan' => 'array',
        'forecast_results_json' => 'array',
        'reconciled_results_json' => 'array',
        'uncertainty_validated' => 'boolean',
    ];

    public function batch()
    {
        return $this->belongsTo(PredictionBatch::class, 'prediction_batch_id');
    }
}
