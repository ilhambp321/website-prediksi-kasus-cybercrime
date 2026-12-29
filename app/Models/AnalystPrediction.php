<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystPrediction extends Model
{
    protected $guarded = [];

    protected $casts = [
        'rows_json' => 'array',
        'alasan_penolakan' => 'array',
        'is_simulation' => 'boolean',
        'last_actual_date' => 'date',
        'published_at' => 'datetime',
    ];

    public function predictionBatch()
    {
        return $this->belongsTo(PredictionBatch::class);
    }
}
