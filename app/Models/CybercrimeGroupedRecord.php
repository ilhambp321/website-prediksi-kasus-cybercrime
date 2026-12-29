<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CybercrimeGroupedRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tahun' => 'integer',
        'bulan' => 'integer',
        'minggu_ke' => 'integer',
        'total_kasus' => 'integer',
        'jumlah_kerugian_rp' => 'integer',
    ];

    public function datasetVersion()
    {
        return $this->belongsTo(DatasetVersion::class);
    }
}
