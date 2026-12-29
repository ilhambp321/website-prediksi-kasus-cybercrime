<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionReconciliation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'adjustment_factors_json' => 'array',
        'before_after_json' => 'array',
        'is_consistent' => 'boolean',
    ];

    public function batch()
    {
        return $this->belongsTo(PredictionBatch::class, 'prediction_batch_id');
    }
}
