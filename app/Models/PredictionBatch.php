<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PredictionBatch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'summary_json' => 'array',
        'projection_scenarios_json' => 'array',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function items()
    {
        return $this->hasMany(PredictionBatchItem::class)->orderBy('config_order');
    }

    public function reconciliation()
    {
        return $this->hasOne(PredictionReconciliation::class)->latestOfMany();
    }
}
