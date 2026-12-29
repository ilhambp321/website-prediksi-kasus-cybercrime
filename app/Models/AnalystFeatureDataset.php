<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalystFeatureDataset extends Model
{
    protected $guarded = [];

    protected $casts = [
        'feature_list_json' => 'array',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }
}
