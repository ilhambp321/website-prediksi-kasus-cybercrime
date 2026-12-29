<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatasetSplit extends Model
{
    protected $guarded = [];

    protected $casts = [
        'train_start' => 'date',
        'train_end' => 'date',
        'test_start' => 'date',
        'test_end' => 'date',
        'cut_off_date' => 'date',
        'feature_columns' => 'array',
        'preprocessing_manifest' => 'array',
        'validation_result' => 'array',
        'waktu_koreksi' => 'datetime',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }
}
